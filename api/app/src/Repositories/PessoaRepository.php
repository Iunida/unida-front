<?php
declare(strict_types=1);

namespace Unida\Repositories;

use Unida\Infra\Database;

final class PessoaRepository
{
    private const CAMPOS_EDITAVEIS = [
        'nome', 'tipo', 'is_admin', 'senha_hash', 'descadastrado_em',
    ];

    public function __construct(private readonly Database $db)
    {
    }

    /** @return array<string, mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->linha('SELECT * FROM pessoas WHERE id = ?', [$id]);
    }

    /** @return array<string, mixed>|null */
    public function buscarPorTelefone(string $telefone): ?array
    {
        return $this->db->linha('SELECT * FROM pessoas WHERE telefone = ?', [$telefone]);
    }

    /** @return array<string, mixed>|null */
    public function buscarPorTokenDispositivo(string $hash): ?array
    {
        return $this->db->linha('SELECT * FROM pessoas WHERE token_dispositivo_hash = ?', [$hash]);
    }

    /** @param array<string, mixed> $pessoa */
    public function inserir(array $pessoa): int
    {
        $this->db->executar(
            'INSERT INTO pessoas (
                nome, telefone, tipo, primeira_resposta, aniversario_dia, aniversario_mes,
                como_conheceu, como_conheceu_texto, quer_devocional, quer_programacao,
                consentimento_em, consentimento_versao, token_dispositivo_hash, is_admin, senha_hash, criado_em
             ) VALUES (
                :nome, :telefone, :tipo, :primeira_resposta, :aniversario_dia, :aniversario_mes,
                :como_conheceu, :como_conheceu_texto, :quer_devocional, :quer_programacao,
                :consentimento_em, :consentimento_versao, :token_dispositivo_hash, :is_admin, :senha_hash, :criado_em
             )',
            $pessoa
        );
        return $this->db->ultimoId();
    }

    /** @param array<string, mixed> $campos */
    public function atualizar(int $id, array $campos): void
    {
        $sets = [];
        $valores = [];
        foreach ($campos as $campo => $valor) {
            if (!in_array($campo, self::CAMPOS_EDITAVEIS, true)) {
                throw new \LogicException("Campo não editável: {$campo}");
            }
            $sets[] = "{$campo} = ?";
            $valores[] = $valor;
        }
        $valores[] = date('Y-m-d H:i:s');
        $valores[] = $id;
        $this->db->executar('UPDATE pessoas SET ' . implode(', ', $sets) . ', atualizado_em = ? WHERE id = ?', $valores);
    }

    public function remover(int $id): void
    {
        $this->db->executar('DELETE FROM pessoas WHERE id = ?', [$id]);
    }

    /** Uma visita por pessoa por dia: escanear o QR duas vezes no mesmo culto não conta em dobro. */
    public function registrarVisita(int $pessoaId, string $origem, ?int $registradoPor): void
    {
        $this->db->executar(
            'INSERT INTO visitas (pessoa_id, data, origem, registrado_por, criado_em) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$pessoaId, date('Y-m-d'), $origem, $registradoPor, date('Y-m-d H:i:s')]
        );
    }

    public function contarAdmins(): int
    {
        return (int) $this->db->valor('SELECT COUNT(*) FROM pessoas WHERE is_admin = 1');
    }

    public function contarDestinatariosProgramacao(): int
    {
        return (int) $this->db->valor(
            'SELECT COUNT(*) FROM pessoas WHERE quer_programacao = 1 AND descadastrado_em IS NULL'
        );
    }

    /** @return list<array<string, mixed>> */
    public function listarComVisitas(): array
    {
        return $this->db->linhas(
            'SELECT p.id, p.nome, p.telefone, p.tipo, p.primeira_resposta, p.aniversario_dia, p.aniversario_mes,
                    p.como_conheceu, p.como_conheceu_texto, p.quer_devocional, p.quer_programacao,
                    p.descadastrado_em, p.is_admin, p.criado_em,
                    COUNT(v.id) AS visitas, MIN(v.data) AS primeira_visita, MAX(v.data) AS ultima_visita
             FROM pessoas p
             LEFT JOIN visitas v ON v.pessoa_id = p.id
             GROUP BY p.id
             ORDER BY COALESCE(MAX(v.data), DATE(p.criado_em)) DESC, p.nome'
        );
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function listarParaContatos(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        return $this->db->linhas(
            "SELECT nome, telefone, tipo FROM pessoas
             WHERE id IN ({$marcadores}) AND descadastrado_em IS NULL
             ORDER BY nome",
            $ids
        );
    }
}
