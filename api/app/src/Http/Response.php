<?php
declare(strict_types=1);

namespace Unida\Http;

final class Response
{
    /** @param array<string, string> $cabecalhos */
    private function __construct(
        private readonly int $status,
        private readonly string $corpo,
        private readonly array $cabecalhos,
    ) {
    }

    public static function json(mixed $dados, int $status = 200): self
    {
        $corpo = json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return new self($status, $corpo, ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function ok(): self
    {
        return self::json(['ok' => true]);
    }

    public static function arquivo(string $conteudo, string $tipo, string $nomeArquivo): self
    {
        return new self(200, $conteudo, [
            'Content-Type' => $tipo,
            'Content-Disposition' => 'attachment; filename="' . $nomeArquivo . '"',
        ]);
    }

    public function enviar(): void
    {
        http_response_code($this->status);

        $padrao = [
            // Dados pessoais: nada de cache no navegador, no nginx ou em proxy no caminho.
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex',
        ];

        foreach ($this->cabecalhos + $padrao as $nome => $valor) {
            header($nome . ': ' . $valor);
        }

        echo $this->corpo;
    }
}
