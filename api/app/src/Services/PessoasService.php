<?php
declare(strict_types=1);

namespace Unida\Services;

use Unida\Domain\Telefone;
use Unida\Domain\Vcard;
use Unida\Http\HttpException;
use Unida\Repositories\AuditoriaRepository;
use Unida\Repositories\PessoaRepository;
use Unida\Repositories\TokenSenhaRepository;
use Unida\Security\Tokens;

/** Tela "Cadastros" da área logada. */
final class PessoasService
{
    private const VALIDADE_LINK_SENHA = 24 * 3600;
    private const MAXIMO_CONTATOS = 5000;

    public function __construct(
        private readonly PessoaRepository $pessoas,
        private readonly TokenSenhaRepository $tokens,
        private readonly AuditoriaRepository $auditoria,
        private readonly string $urlSite,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function listar(): array
    {
        return array_map(static fn (array $p): array => [
            'id' => (int) $p['id'],
            'nome' => $p['nome'],
            'telefone' => Telefone::formatar((string) $p['telefone']),
            // Sem o "+", que é o formato dos links wa.me.
            'whatsapp' => substr((string) $p['telefone'], 1),
            'tipo' => $p['tipo'],
            'primeiraResposta' => $p['primeira_resposta'],
            'visitas' => (int) $p['visitas'],
            'primeiraVisita' => $p['primeira_visita'],
            'ultimaVisita' => $p['ultima_visita'],
            'aniversario' => $p['aniversario_dia'] !== null
                ? sprintf('%02d/%02d', $p['aniversario_dia'], $p['aniversario_mes'])
                : null,
            'comoConheceu' => $p['como_conheceu'],
            'comoConheceuTexto' => $p['como_conheceu_texto'],
            'querDevocional' => (int) $p['quer_devocional'] === 1,
            'querProgramacao' => (int) $p['quer_programacao'] === 1,
            'descadastrado' => $p['descadastrado_em'] !== null,
            'isAdmin' => (int) $p['is_admin'] === 1,
            'cadastradoEm' => substr((string) $p['criado_em'], 0, 10),
        ], $this->pessoas->listarComVisitas());
    }

    public function alterarTipo(int $id, mixed $tipo, int $atorId): void
    {
        if (!in_array($tipo, ['visitante', 'membro'], true)) {
            throw new HttpException(400, 'Tipo inválido.');
        }
        $this->exigirPessoa($id);
        $this->pessoas->atualizar($id, ['tipo' => $tipo]);
        $this->auditoria->registrar($atorId, 'alterou-tipo', $id, $tipo);
    }

    public function registrarVisita(int $id, int $atorId): void
    {
        $this->exigirPessoa($id);
        $this->pessoas->registrarVisita($id, 'acolhimento', $atorId);
        $this->auditoria->registrar($atorId, 'registrou-visita', $id);
    }

    /** @return array{link: string|null} */
    public function definirAdmin(int $id, mixed $admin, int $atorId): array
    {
        if (!is_bool($admin)) {
            throw new HttpException(400, 'Requisição inválida.');
        }
        $pessoa = $this->exigirPessoa($id);
        $jaEhAdmin = (int) $pessoa['is_admin'] === 1;

        if ($admin) {
            if (!$jaEhAdmin) {
                $this->pessoas->atualizar($id, ['is_admin' => 1]);
                $this->auditoria->registrar($atorId, 'tornou-admin', $id);
            }
            return ['link' => $this->gerarLinkSenha($id, $atorId)];
        }

        if ($jaEhAdmin && $this->pessoas->contarAdmins() <= 1) {
            throw new HttpException(409, 'Não dá para tirar o último admin. Torne outra pessoa admin antes.');
        }
        $this->tokens->invalidarDaPessoa($id);
        $this->pessoas->atualizar($id, ['is_admin' => 0, 'senha_hash' => null]);
        $this->auditoria->registrar($atorId, 'removeu-admin', $id);

        return ['link' => null];
    }

    /** @return array{link: string} */
    public function novoLinkSenha(int $id, int $atorId): array
    {
        $pessoa = $this->exigirPessoa($id);
        if ((int) $pessoa['is_admin'] !== 1) {
            throw new HttpException(409, 'Essa pessoa não é admin.');
        }
        return ['link' => $this->gerarLinkSenha($id, $atorId)];
    }

    public function remover(int $id, int $atorId): void
    {
        if ($id === $atorId) {
            throw new HttpException(409, 'Você não pode remover o seu próprio cadastro por aqui.');
        }
        $pessoa = $this->exigirPessoa($id);
        if ((int) $pessoa['is_admin'] === 1 && $this->pessoas->contarAdmins() <= 1) {
            throw new HttpException(409, 'Não dá para remover o último admin.');
        }
        $this->pessoas->remover($id);
        // Sem o nome: o cadastro foi apagado e o registro não deve guardar dado pessoal.
        $this->auditoria->registrar($atorId, 'removeu-cadastro', $id);
    }

    /** Gera o .vcf das pessoas escolhidas na tela. Quem pediu para não receber mensagens fica de fora. */
    public function exportarContatos(mixed $ids, int $atorId): string
    {
        if (!is_array($ids) || count($ids) > self::MAXIMO_CONTATOS) {
            throw new HttpException(400, 'Lista de contatos inválida.');
        }
        $idsValidos = array_values(array_unique(array_filter($ids, static fn ($id): bool => is_int($id) && $id > 0)));
        $pessoas = $this->pessoas->listarParaContatos($idsValidos);
        $this->auditoria->registrar($atorId, 'exportou-contatos', null, (string) count($pessoas));

        return Vcard::gerar($pessoas);
    }

    private function gerarLinkSenha(int $pessoaId, int $atorId): string
    {
        $this->tokens->invalidarDaPessoa($pessoaId);
        $token = Tokens::novo();
        $this->tokens->criar(
            $pessoaId,
            Tokens::hash($token),
            date('Y-m-d H:i:s', time() + self::VALIDADE_LINK_SENHA),
            $atorId
        );
        $this->auditoria->registrar($atorId, 'gerou-link-senha', $pessoaId);

        // O token vai depois do "#", que o navegador nunca manda para o servidor (não cai em log).
        return rtrim($this->urlSite, '/') . '/admin/criar-senha#' . $token;
    }

    /** @return array<string, mixed> */
    private function exigirPessoa(int $id): array
    {
        $pessoa = $this->pessoas->buscarPorId($id);
        if ($pessoa === null) {
            throw new HttpException(404, 'Cadastro não encontrado.');
        }
        return $pessoa;
    }
}
