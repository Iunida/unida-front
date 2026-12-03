<?php
declare(strict_types=1);

namespace Unida\Domain;

final class Telefone
{
    /**
     * Aceita "(11) 94530-8006", "11945308006" ou "+55 11 94530-8006" e devolve "+5511945308006".
     * Só celular brasileiro (DDD sem zero + 9 + 8 dígitos), que é o que o WhatsApp usa.
     */
    public static function normalizar(mixed $entrada): ?string
    {
        if (!is_string($entrada) || strlen($entrada) > 30) {
            return null;
        }
        $digitos = (string) preg_replace('/\D/', '', $entrada);
        if (strlen($digitos) === 13 && str_starts_with($digitos, '55')) {
            $digitos = substr($digitos, 2);
        }
        if (!preg_match('/^[1-9]{2}9\d{8}$/', $digitos)) {
            return null;
        }
        return '+55' . $digitos;
    }

    public static function formatar(string $e164): string
    {
        $digitos = substr($e164, 3);
        return sprintf('(%s) %s-%s', substr($digitos, 0, 2), substr($digitos, 2, 5), substr($digitos, 7));
    }
}
