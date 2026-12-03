<?php
declare(strict_types=1);

namespace Unida\Domain;

use DateTimeImmutable;

/** Monta o texto do horário no mesmo formato que o site já usava: "Domingo, dia 13, às 10h30". */
final class HorarioEvento
{
    private const DIAS_PT = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];
    private const DIAS_EN = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public static function pt(DateTimeImmutable $inicio, bool $diaInteiro): string
    {
        $texto = self::DIAS_PT[(int) $inicio->format('w')] . ', dia ' . $inicio->format('j');
        if ($diaInteiro) {
            return $texto;
        }
        $minutos = $inicio->format('i');
        return $texto . ', às ' . $inicio->format('G') . 'h' . ($minutos === '00' ? '' : $minutos);
    }

    public static function en(DateTimeImmutable $inicio, bool $diaInteiro): string
    {
        $texto = self::DIAS_EN[(int) $inicio->format('w')] . ', the ' . $inicio->format('jS');
        if ($diaInteiro) {
            return $texto;
        }
        $hora = $inicio->format('i') === '00' ? $inicio->format('g A') : $inicio->format('g:i A');
        return $texto . ', at ' . $hora;
    }
}
