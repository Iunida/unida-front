<?php
declare(strict_types=1);

namespace Unida\Security;

use Unida\Http\HttpException;

/** Confirma com a Cloudflare que o formulário foi enviado por uma pessoa, não por um robô. */
final class Turnstile
{
    private const URL_VERIFICACAO = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private readonly string $siteKey,
        private readonly string $secretKey,
    ) {
    }

    public function ativo(): bool
    {
        return $this->siteKey !== '' && $this->secretKey !== '';
    }

    public function siteKey(): ?string
    {
        return $this->ativo() ? $this->siteKey : null;
    }

    public function validar(mixed $token, string $ip): void
    {
        if (!$this->ativo()) {
            return;
        }
        if (!is_string($token) || $token === '' || strlen($token) > 2048) {
            throw new HttpException(400, 'Confirme que você não é um robô.');
        }

        $resposta = $this->postar(['secret' => $this->secretKey, 'response' => $token, 'remoteip' => $ip]);
        $dados = $resposta !== null ? json_decode($resposta, true) : null;

        if (!is_array($dados) || ($dados['success'] ?? false) !== true) {
            throw new HttpException(400, 'Não conseguimos confirmar que você não é um robô. Tente de novo.');
        }
    }

    /** @param array<string, string> $campos */
    private function postar(array $campos): ?string
    {
        $corpo = http_build_query($campos);

        if (function_exists('curl_init')) {
            $curl = curl_init(self::URL_VERIFICACAO);
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $corpo,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
            ]);
            $resposta = curl_exec($curl);
            curl_close($curl);
            return is_string($resposta) ? $resposta : null;
        }

        $contexto = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => $corpo,
            'timeout' => 8,
        ]]);
        $resposta = @file_get_contents(self::URL_VERIFICACAO, false, $contexto);
        return is_string($resposta) ? $resposta : null;
    }
}
