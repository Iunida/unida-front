<?php
declare(strict_types=1);

namespace Unida\Repositories;

use Unida\Infra\Database;

final class TokenSenhaRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function criar(int $pessoaId, string $hash, string $expiraEm, ?int $criadoPor): void
    {
        $this->db->executar(
            'INSERT INTO tokens_senha (pessoa_id, token_hash, expira_em, criado_por, criado_em) VALUES (?, ?, ?, ?, ?)',
            [$pessoaId, $hash, $expiraEm, $criadoPor, date('Y-m-d H:i:s')]
        );
    }

    /** @return array<string, mixed>|null */
    public function buscarValido(string $hash): ?array
    {
        return $this->db->linha(
            'SELECT * FROM tokens_senha WHERE token_hash = ? AND usado_em IS NULL AND expira_em > ?',
            [$hash, date('Y-m-d H:i:s')]
        );
    }

    public function marcarUsado(int $id): void
    {
        $this->db->executar('UPDATE tokens_senha SET usado_em = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public function invalidarDaPessoa(int $pessoaId): void
    {
        $this->db->executar('DELETE FROM tokens_senha WHERE pessoa_id = ? AND usado_em IS NULL', [$pessoaId]);
    }
}
