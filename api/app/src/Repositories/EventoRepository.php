<?php
declare(strict_types=1);

namespace Unida\Repositories;

use Unida\Infra\Database;

final class EventoRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function listarEntre(string $inicio, string $fim): array
    {
        return $this->db->linhas(
            'SELECT * FROM eventos WHERE inicio >= ? AND inicio < ? ORDER BY inicio',
            [$inicio, $fim]
        );
    }

    /** @return list<array<string, mixed>> */
    public function listarDesde(string $inicio): array
    {
        return $this->db->linhas('SELECT * FROM eventos WHERE inicio >= ? ORDER BY inicio', [$inicio]);
    }

    /** @return array<string, mixed>|null */
    public function buscar(int $id): ?array
    {
        return $this->db->linha('SELECT * FROM eventos WHERE id = ?', [$id]);
    }

    /** @param array<string, mixed> $evento */
    public function inserir(array $evento): int
    {
        $this->db->executar(
            'INSERT INTO eventos (inicio, dia_inteiro, titulo_pt, titulo_en, icone, link, lembrar_vespera, criado_em)
             VALUES (:inicio, :dia_inteiro, :titulo_pt, :titulo_en, :icone, :link, :lembrar_vespera, :criado_em)',
            $evento + ['criado_em' => date('Y-m-d H:i:s')]
        );
        return $this->db->ultimoId();
    }

    /** @param array<string, mixed> $evento */
    public function atualizar(int $id, array $evento): void
    {
        $this->db->executar(
            'UPDATE eventos SET inicio = :inicio, dia_inteiro = :dia_inteiro, titulo_pt = :titulo_pt,
                    titulo_en = :titulo_en, icone = :icone, link = :link, lembrar_vespera = :lembrar_vespera,
                    atualizado_em = :atualizado_em
             WHERE id = :id',
            $evento + ['atualizado_em' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    public function remover(int $id): void
    {
        $this->db->executar('DELETE FROM eventos WHERE id = ?', [$id]);
    }
}
