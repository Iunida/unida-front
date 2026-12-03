<?php
declare(strict_types=1);

namespace Unida\Security;

use Unida\Http\HttpException;
use Unida\Infra\Database;

/**
 * Conta tentativas por ação (cadastro, login...) e barra quem passa do limite na janela de tempo.
 * O identificador (IP ou telefone) vira um HMAC antes de ir para o banco.
 */
final class LimiteTentativas
{
    public function __construct(
        private readonly Database $db,
        private readonly string $segredo,
    ) {
    }

    public function registrar(string $acao, string $identificador, int $maximo, int $janelaSegundos): void
    {
        $chave = $this->chave($acao, $identificador);
        $agora = date('Y-m-d H:i:s');
        $expira = date('Y-m-d H:i:s', time() + $janelaSegundos);

        // A ordem importa: o MySQL avalia as atribuições da esquerda para a direita.
        $this->db->executar(
            'INSERT INTO limites (chave, contador, expira_em) VALUES (:chave, 1, :expira)
             ON DUPLICATE KEY UPDATE
               contador = IF(expira_em <= :agora, 1, contador + 1),
               expira_em = IF(expira_em <= :agora2, :expira2, expira_em)',
            ['chave' => $chave, 'expira' => $expira, 'agora' => $agora, 'agora2' => $agora, 'expira2' => $expira]
        );

        if (random_int(1, 100) === 1) {
            $this->db->executar('DELETE FROM limites WHERE expira_em <= ?', [$agora]);
        }

        $contador = (int) $this->db->valor('SELECT contador FROM limites WHERE chave = ?', [$chave]);
        if ($contador > $maximo) {
            throw new HttpException(429, 'Muitas tentativas seguidas. Aguarde alguns minutos e tente de novo.');
        }
    }

    public function limpar(string $acao, string $identificador): void
    {
        $this->db->executar('DELETE FROM limites WHERE chave = ?', [$this->chave($acao, $identificador)]);
    }

    private function chave(string $acao, string $identificador): string
    {
        return hash_hmac('sha256', $acao . '|' . $identificador, $this->segredo);
    }
}
