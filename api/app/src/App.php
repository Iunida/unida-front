<?php
declare(strict_types=1);

namespace Unida;

use Unida\Controllers\Admin\AutenticacaoController;
use Unida\Controllers\Admin\EventosController;
use Unida\Controllers\Admin\PessoasController;
use Unida\Controllers\CadastroController;
use Unida\Controllers\ProgramacaoController;
use Unida\Http\HttpException;
use Unida\Http\Request;
use Unida\Http\Response;
use Unida\Http\Router;
use Unida\Infra\Database;
use Unida\Repositories\AuditoriaRepository;
use Unida\Repositories\EventoRepository;
use Unida\Repositories\PessoaRepository;
use Unida\Repositories\TokenSenhaRepository;
use Unida\Security\LimiteTentativas;
use Unida\Security\SessaoAdmin;
use Unida\Security\Turnstile;
use Unida\Services\AutenticacaoService;
use Unida\Services\CadastroService;
use Unida\Services\EventosService;
use Unida\Services\PessoasService;

/** Monta as dependências (o papel do container de DI numa API .NET) e registra as rotas. */
final class App
{
    /** @var array<string, object> */
    private array $instancias = [];

    /** @param array<string, mixed> $config */
    public function __construct(private readonly array $config)
    {
    }

    public function executar(): void
    {
        $request = Request::capturar();

        try {
            $this->validarConfig();
            $resposta = $this->rotas()->despachar($request);
        } catch (HttpException $erro) {
            $resposta = Response::json(['erro' => $erro->getMessage()], $erro->status);
        } catch (\Throwable $erro) {
            // O detalhe vai só para o log do servidor; quem chamou recebe uma mensagem genérica.
            error_log('[unida-api] ' . $erro);
            $resposta = Response::json(['erro' => 'Algo deu errado do nosso lado. Tente de novo em instantes.'], 500);
        }

        $resposta->enviar();
    }

    private function rotas(): Router
    {
        $r = new Router();

        // Públicas: página do QR Code, descadastro e programação do site.
        $r->adicionar('GET', '/saude', fn () => $this->saude());
        $r->adicionar('GET', '/config', fn () => $this->cadastroController()->config());
        $r->adicionar('GET', '/programacao', fn (Request $q) => $this->programacaoController()->listar($q));
        $r->adicionar('POST', '/cadastro', fn (Request $q) => $this->cadastroController()->cadastrar($q));
        $r->adicionar('POST', '/visita', fn (Request $q) => $this->cadastroController()->registrarVisita($q));
        $r->adicionar('POST', '/descadastrar', fn (Request $q) => $this->cadastroController()->descadastrar($q));
        $r->adicionar('POST', '/eu/apagar', fn (Request $q) => $this->cadastroController()->apagarMeusDados($q));

        // Entrada na área logada.
        $r->adicionar('POST', '/admin/entrar', fn (Request $q) => $this->autenticacaoController()->entrar($q));
        $r->adicionar('POST', '/admin/sair', fn () => $this->autenticacaoController()->sair());
        $r->adicionar('GET', '/admin/primeiro-acesso', fn () => $this->autenticacaoController()->primeiroAcessoDisponivel());
        $r->adicionar('POST', '/admin/primeiro-acesso', fn (Request $q) => $this->autenticacaoController()->primeiroAcesso($q));
        $r->adicionar('POST', '/admin/criar-senha', fn (Request $q) => $this->autenticacaoController()->criarSenha($q));

        // Área logada: toda rota daqui para baixo passa pelo admin().
        $r->adicionar('GET', '/admin/eu', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->autenticacaoController()->eu($ator)
        ));

        $r->adicionar('GET', '/admin/pessoas', $this->admin(fn () => $this->pessoasController()->listar()));
        $r->adicionar('PATCH', '/admin/pessoas/{id}', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->pessoasController()->alterarTipo($q, $p['id'], (int) $ator['id'])
        ));
        $r->adicionar('DELETE', '/admin/pessoas/{id}', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->pessoasController()->remover($p['id'], (int) $ator['id'])
        ));
        $r->adicionar('POST', '/admin/pessoas/{id}/visitas', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->pessoasController()->registrarVisita($p['id'], (int) $ator['id'])
        ));
        $r->adicionar('PUT', '/admin/pessoas/{id}/admin', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->pessoasController()->definirAdmin($q, $p['id'], (int) $ator['id'])
        ));
        $r->adicionar('POST', '/admin/pessoas/{id}/link-senha', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->pessoasController()->novoLinkSenha($p['id'], (int) $ator['id'])
        ));
        $r->adicionar('POST', '/admin/pessoas/contatos', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->pessoasController()->exportarContatos($q, (int) $ator['id'])
        ));

        $r->adicionar('GET', '/admin/eventos', $this->admin(fn () => $this->eventosController()->listar()));
        $r->adicionar('POST', '/admin/eventos', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->eventosController()->criar($q, (int) $ator['id'])
        ));
        $r->adicionar('PUT', '/admin/eventos/{id}', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->eventosController()->atualizar($q, $p['id'], (int) $ator['id'])
        ));
        $r->adicionar('DELETE', '/admin/eventos/{id}', $this->admin(
            fn (Request $q, array $p, array $ator) => $this->eventosController()->remover($p['id'], (int) $ator['id'])
        ));

        return $r;
    }

    /**
     * Protege uma rota da área logada: exige sessão válida, confere no banco se a pessoa
     * ainda é admin (quem perdeu o acesso sai na hora) e, em ações que mudam dados, o XSRF.
     *
     * @param callable(Request, array<string, int>, array<string, mixed>): Response $acao
     * @return callable(Request, array<string, int>): Response
     */
    private function admin(callable $acao): callable
    {
        return function (Request $request, array $parametros) use ($acao): Response {
            $sessao = $this->sessao();
            $id = $sessao->pessoaId();
            $ator = $id !== null ? $this->pessoaRepository()->buscarPorId($id) : null;

            if ($ator === null || (int) $ator['is_admin'] !== 1) {
                if ($id !== null) {
                    $sessao->sair();
                }
                throw new HttpException(401, 'Faça login para continuar.');
            }

            if ($request->metodo !== 'GET') {
                $sessao->validarXsrf($request->cabecalho('X-XSRF-TOKEN'));
            }

            return $acao($request, $parametros, $ator);
        };
    }

    private function saude(): Response
    {
        $this->db()->valor('SELECT 1');
        return Response::ok();
    }

    private function validarConfig(): void
    {
        if (strlen((string) ($this->config['segredo'] ?? '')) < 32) {
            throw new \RuntimeException('config.php: "segredo" precisa ter pelo menos 32 caracteres.');
        }
    }

    /**
     * @template T of object
     * @param callable(): T $criar
     * @return T
     */
    private function unico(string $chave, callable $criar): object
    {
        return $this->instancias[$chave] ??= $criar();
    }

    // Infraestrutura e segurança

    private function db(): Database
    {
        return $this->unico(Database::class, fn () => new Database($this->config['banco']));
    }

    private function sessao(): SessaoAdmin
    {
        return $this->unico(SessaoAdmin::class, fn () => new SessaoAdmin((bool) $this->config['cookie_segura']));
    }

    private function limites(): LimiteTentativas
    {
        return $this->unico(LimiteTentativas::class, fn () => new LimiteTentativas($this->db(), (string) $this->config['segredo']));
    }

    private function turnstile(): Turnstile
    {
        return $this->unico(Turnstile::class, fn () => new Turnstile(
            (string) ($this->config['turnstile']['site_key'] ?? ''),
            (string) ($this->config['turnstile']['secret_key'] ?? ''),
        ));
    }

    // Repositórios

    private function pessoaRepository(): PessoaRepository
    {
        return $this->unico(PessoaRepository::class, fn () => new PessoaRepository($this->db()));
    }

    private function eventoRepository(): EventoRepository
    {
        return $this->unico(EventoRepository::class, fn () => new EventoRepository($this->db()));
    }

    private function tokenSenhaRepository(): TokenSenhaRepository
    {
        return $this->unico(TokenSenhaRepository::class, fn () => new TokenSenhaRepository($this->db()));
    }

    private function auditoriaRepository(): AuditoriaRepository
    {
        return $this->unico(AuditoriaRepository::class, fn () => new AuditoriaRepository($this->db()));
    }

    // Serviços

    private function eventosService(): EventosService
    {
        return $this->unico(EventosService::class, fn () => new EventosService(
            $this->eventoRepository(),
            $this->pessoaRepository(),
            $this->auditoriaRepository(),
            (float) ($this->config['preco_mensagem_marketing'] ?? 0),
        ));
    }

    // Controllers

    private function cadastroController(): CadastroController
    {
        return new CadastroController(
            new CadastroService($this->db(), $this->pessoaRepository(), $this->auditoriaRepository()),
            $this->turnstile(),
            $this->limites(),
            (string) ($this->config['canal_whatsapp'] ?? ''),
        );
    }

    private function programacaoController(): ProgramacaoController
    {
        return new ProgramacaoController($this->eventosService());
    }

    private function autenticacaoController(): AutenticacaoController
    {
        return new AutenticacaoController(
            new AutenticacaoService(
                $this->pessoaRepository(),
                $this->tokenSenhaRepository(),
                $this->auditoriaRepository(),
                $this->sessao(),
                $this->limites(),
                (string) ($this->config['chave_instalacao'] ?? ''),
            ),
            $this->sessao(),
        );
    }

    private function pessoasController(): PessoasController
    {
        return new PessoasController(new PessoasService(
            $this->pessoaRepository(),
            $this->tokenSenhaRepository(),
            $this->auditoriaRepository(),
            (string) $this->config['url_site'],
        ));
    }

    private function eventosController(): EventosController
    {
        return new EventosController($this->eventosService());
    }
}
