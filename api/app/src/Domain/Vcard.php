<?php
declare(strict_types=1);

namespace Unida\Domain;

/** Arquivo .vcf que o celular importa de uma vez para a agenda. */
final class Vcard
{
    /** @param list<array<string, mixed>> $pessoas */
    public static function gerar(array $pessoas): string
    {
        $cartoes = [];
        foreach ($pessoas as $pessoa) {
            $nome = self::escapar((string) $pessoa['nome']);
            $cartoes[] = implode("\r\n", [
                'BEGIN:VCARD',
                'VERSION:3.0',
                'FN:' . $nome,
                'N:;' . $nome . ';;;',
                'TEL;TYPE=CELL:' . $pessoa['telefone'],
                'NOTE:' . ($pessoa['tipo'] === 'membro' ? 'Membro' : 'Visitante') . ' - Igreja Unida',
                'END:VCARD',
            ]);
        }
        return $cartoes === [] ? '' : implode("\r\n", $cartoes) . "\r\n";
    }

    private static function escapar(string $valor): string
    {
        return str_replace(['\\', ',', ';'], ['\\\\', '\\,', '\\;'], $valor);
    }
}
