<?php
declare(strict_types=1);

namespace Unida\Http;

final class Request
{
    private const TAMANHO_MAXIMO_CORPO = 64 * 1024;

    /**
     * @param array<string, mixed> $query
     * @param array<string, string> $cabecalhos
     */
    private function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly array $query,
        private readonly array $cabecalhos,
        private readonly string $corpo,
        public readonly string $ip,
    ) {
    }

    public static function capturar(): self
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        // A API mora em /api; o roteador trabalha com o caminho sem esse prefixo.
        $caminho = '/' . trim((string) preg_replace('#^/api(?=/|$)#', '', $uri), '/');

        $cabecalhos = [];
        foreach ($_SERVER as $chave => $valor) {
            if (str_starts_with((string) $chave, 'HTTP_')) {
                $cabecalhos[strtolower(str_replace('_', '-', substr((string) $chave, 5)))] = (string) $valor;
            }
        }

        $corpo = (string) file_get_contents('php://input', false, null, 0, self::TAMANHO_MAXIMO_CORPO);

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $caminho,
            $_GET,
            $cabecalhos,
            $corpo,
            self::ipDoCliente(),
        );
    }

    public function cabecalho(string $nome): ?string
    {
        return $this->cabecalhos[strtolower($nome)] ?? null;
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        if ($this->corpo === '') {
            return [];
        }
        $dados = json_decode($this->corpo, true);
        if (!is_array($dados)) {
            throw new HttpException(400, 'Requisição inválida.');
        }
        return $dados;
    }

    private static function ipDoCliente(): string
    {
        $remoto = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // Na Hostnet o nginx fica na frente do Apache. Quando o pedido vem dele (IP interno),
        // o IP real do visitante chega no cabeçalho que o próprio nginx preenche.
        $vemDeProxyInterno = filter_var(
            $remoto,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;

        if ($vemDeProxyInterno) {
            $real = $_SERVER['HTTP_X_REAL_IP'] ?? '';
            if (filter_var($real, FILTER_VALIDATE_IP)) {
                return $real;
            }
            $encaminhados = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
            $ultimo = (string) end($encaminhados);
            if (filter_var($ultimo, FILTER_VALIDATE_IP)) {
                return $ultimo;
            }
        }

        return $remoto;
    }
}
