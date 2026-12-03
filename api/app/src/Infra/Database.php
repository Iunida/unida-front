<?php
declare(strict_types=1);

namespace Unida\Infra;

use PDO;
use PDOStatement;

/** Acesso ao MySQL. Sempre com consultas parametrizadas: nada de montar SQL com texto do usuário. */
final class Database
{
    private ?PDO $pdo = null;

    /** @param array{host: string, porta?: int, nome: string, usuario: string, senha: string} $config */
    public function __construct(private readonly array $config)
    {
    }

    /** @param array<int|string, mixed> $parametros */
    public function executar(string $sql, array $parametros = []): PDOStatement
    {
        $comando = $this->pdo()->prepare($sql);
        $comando->execute($parametros);
        return $comando;
    }

    /**
     * @param array<int|string, mixed> $parametros
     * @return array<string, mixed>|null
     */
    public function linha(string $sql, array $parametros = []): ?array
    {
        $linha = $this->executar($sql, $parametros)->fetch();
        return $linha === false ? null : $linha;
    }

    /**
     * @param array<int|string, mixed> $parametros
     * @return list<array<string, mixed>>
     */
    public function linhas(string $sql, array $parametros = []): array
    {
        return $this->executar($sql, $parametros)->fetchAll();
    }

    /** @param array<int|string, mixed> $parametros */
    public function valor(string $sql, array $parametros = []): mixed
    {
        $valor = $this->executar($sql, $parametros)->fetchColumn();
        return $valor === false ? null : $valor;
    }

    public function ultimoId(): int
    {
        return (int) $this->pdo()->lastInsertId();
    }

    /**
     * @template T
     * @param callable(): T $operacao
     * @return T
     */
    public function transacao(callable $operacao): mixed
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();
        try {
            $resultado = $operacao();
            $pdo->commit();
            return $resultado;
        } catch (\Throwable $erro) {
            $pdo->rollBack();
            throw $erro;
        }
    }

    public static function ehDuplicado(\PDOException $erro): bool
    {
        return ($erro->errorInfo[1] ?? null) === 1062;
    }

    private function pdo(): PDO
    {
        if ($this->pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $this->config['host'],
                $this->config['porta'] ?? 3306,
                $this->config['nome']
            );
            $this->pdo = new PDO($dsn, $this->config['usuario'], $this->config['senha'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return $this->pdo;
    }
}
