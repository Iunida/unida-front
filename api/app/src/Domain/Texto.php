<?php
declare(strict_types=1);

namespace Unida\Domain;

final class Texto
{
    /** Tira caracteres de controle e espaços repetidos. Devolve null se não sobrar nada. */
    public static function limpar(mixed $valor): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $texto = (string) preg_replace('/[\x00-\x1F\x7F]/u', ' ', $valor);
        $texto = trim((string) preg_replace('/\s+/u', ' ', $texto));
        return $texto === '' ? null : $texto;
    }

    public static function tamanho(string $texto): int
    {
        return mb_strlen($texto, 'UTF-8');
    }

    public static function primeiroNome(string $nome): string
    {
        return explode(' ', $nome)[0];
    }
}
