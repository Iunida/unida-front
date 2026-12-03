<?php
declare(strict_types=1);

namespace Unida\Repositories;

use Unida\Infra\Database;

/** Registro de quem fez o quê na área logada (promover admin, remover cadastro, exportar contatos...). */
final class AuditoriaRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function registrar(?int $atorId, string $acao, ?int $alvoId = null, ?string $detalhe = null): void
    {
        $this->db->executar(
            'INSERT INTO auditoria (ator_id, acao, alvo_id, detalhe, criado_em) VALUES (?, ?, ?, ?, ?)',
            [$atorId, $acao, $alvoId, $detalhe, date('Y-m-d H:i:s')]
        );
    }
}
