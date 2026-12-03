<?php
declare(strict_types=1);

namespace Unida\Services;

use Unida\Domain\Telefone;
use Unida\Domain\Texto;
use Unida\Http\HttpException;
use Unida\Repositories\AuditoriaRepository;
use Unida\Repositories\PessoaRepository;
use Unida\Repositories\TokenSenhaRepository;
use Unida\Security\LimiteTentativas;
use Unida\Security\SessaoAdmin;
use Unida\Security\Tokens;

final class AutenticacaoService
{
    private const SENHA_MINIMA = 8;
    private const SENHA_MAXIMA = 64;

    // Hash de uma senha qualquer. Quando o telefone não é de admin, comparamos com ele mesmo assim,
    // para o tempo de resposta não denunciar quais números são de admin.
    private const HASH_FALSO = '$2y$10$SqIsuDIfGfBfAYnYzx6SsO8.NzugzdAIs5ajxuxHEyzmwMbn.qYWK';

    public function __construct(
        private readonly PessoaRepository $pessoas,
        private readonly TokenSenhaRepository $tokens,
        private readonly AuditoriaRepository $auditoria,
        private readonly SessaoAdmin $sessao,
        private readonly LimiteTentativas $limites,
        private readonly string $chaveInstalacao,
    ) {
    }

    /** @return array{id: int, nome: string} */
    public function entrar(mixed $telefoneInformado, mixed $senha, string $ip): array
    {
        $this->limites->registrar('login-ip', $ip, 20, 900);

        $telefone = Telefone::normalizar($telefoneInformado);
        if ($telefone !== null) {
            $this->limites->registrar('login-telefone', $telefone, 5, 900);
        }

        $pessoa = $telefone !== null ? $this->pessoas->buscarPorTelefone($telefone) : null;
        $hash = is_string($pessoa['senha_hash'] ?? null) ? $pessoa['senha_hash'] : self::HASH_FALSO;
        $senhaConfere = is_string($senha) && password_verify($senha, $hash);

        if (!$senhaConfere || $pessoa === null || (int) $pessoa['is_admin'] !== 1) {
            throw new HttpException(401, 'WhatsApp ou senha incorretos.');
        }

        $this->limites->limpar('login-telefone', (string) $telefone);
        $id = (int) $pessoa['id'];
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $this->pessoas->atualizar($id, ['senha_hash' => password_hash($senha, PASSWORD_DEFAULT)]);
        }

        $this->sessao->entrar($id);
        $this->auditoria->registrar($id, 'login');

        return ['id' => $id, 'nome' => (string) $pessoa['nome']];
    }

    public function sair(): void
    {
        $this->sessao->sair();
    }

    public function primeiroAcessoDisponivel(): bool
    {
        return $this->pessoas->contarAdmins() === 0;
    }

    /**
     * Cria o primeiro admin. Exige a chave de instalação do config.php e só funciona
     * enquanto não existe nenhum admin.
     *
     * @param array<string, mixed> $dados
     */
    public function primeiroAcesso(array $dados, string $ip): void
    {
        $this->limites->registrar('primeiro-acesso', $ip, 5, 3600);

        if (!$this->primeiroAcessoDisponivel()) {
            throw new HttpException(409, 'O primeiro acesso já foi feito. Entre com seu WhatsApp e senha.');
        }
        $chave = $dados['chave'] ?? null;
        if (strlen($this->chaveInstalacao) < 8 || !is_string($chave) || !hash_equals($this->chaveInstalacao, $chave)) {
            throw new HttpException(403, 'Chave de instalação incorreta.');
        }

        $nome = Texto::limpar($dados['nome'] ?? null);
        if ($nome === null || Texto::tamanho($nome) < 2 || Texto::tamanho($nome) > 60) {
            throw new HttpException(400, 'Informe seu nome (de 2 a 60 letras).');
        }
        $telefone = Telefone::normalizar($dados['telefone'] ?? null);
        if ($telefone === null) {
            throw new HttpException(400, 'Informe um WhatsApp válido, com DDD.');
        }
        $hash = password_hash($this->senhaValida($dados['senha'] ?? null), PASSWORD_DEFAULT);

        $existente = $this->pessoas->buscarPorTelefone($telefone);
        if ($existente !== null) {
            $id = (int) $existente['id'];
            $this->pessoas->atualizar($id, ['is_admin' => 1, 'senha_hash' => $hash]);
        } else {
            $agora = date('Y-m-d H:i:s');
            $id = $this->pessoas->inserir([
                'nome' => $nome,
                'telefone' => $telefone,
                'tipo' => 'membro',
                'primeira_resposta' => 'membro',
                'aniversario_dia' => null,
                'aniversario_mes' => null,
                'como_conheceu' => null,
                'como_conheceu_texto' => null,
                'quer_devocional' => 0,
                'quer_programacao' => 0,
                'consentimento_em' => $agora,
                'consentimento_versao' => CadastroService::VERSAO_CONSENTIMENTO,
                'token_dispositivo_hash' => null,
                'is_admin' => 1,
                'senha_hash' => $hash,
                'criado_em' => $agora,
            ]);
        }

        $this->auditoria->registrar($id, 'primeiro-acesso', $id);
    }

    /** Admin promovido cria a própria senha com o link de uso único que recebeu. */
    public function criarSenha(mixed $token, mixed $senha, string $ip): void
    {
        $this->limites->registrar('criar-senha', $ip, 10, 3600);

        $registro = is_string($token) && $token !== '' && strlen($token) <= 100
            ? $this->tokens->buscarValido(Tokens::hash($token))
            : null;
        $pessoa = $registro !== null ? $this->pessoas->buscarPorId((int) $registro['pessoa_id']) : null;

        if ($registro === null || $pessoa === null || (int) $pessoa['is_admin'] !== 1) {
            throw new HttpException(400, 'Este link não vale mais. Peça um novo para quem te tornou admin.');
        }

        $hash = password_hash($this->senhaValida($senha), PASSWORD_DEFAULT);
        $this->pessoas->atualizar((int) $pessoa['id'], ['senha_hash' => $hash]);
        $this->tokens->marcarUsado((int) $registro['id']);
        $this->tokens->invalidarDaPessoa((int) $pessoa['id']);
        $this->auditoria->registrar((int) $pessoa['id'], 'criou-senha', (int) $pessoa['id']);
    }

    private function senhaValida(mixed $senha): string
    {
        if (!is_string($senha) || mb_strlen($senha, 'UTF-8') < self::SENHA_MINIMA || strlen($senha) > self::SENHA_MAXIMA) {
            throw new HttpException(400, 'A senha precisa ter pelo menos 8 caracteres (e no máximo 64).');
        }
        return $senha;
    }
}
