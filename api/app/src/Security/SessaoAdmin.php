<?php
declare(strict_types=1);

namespace Unida\Security;

use Unida\Http\HttpException;

/**
 * Sessão da área logada. O cookie da sessão é HttpOnly (JavaScript não lê) e só vai para /api.
 * O cookie XSRF-TOKEN é lido pelo Angular e devolvido no cabeçalho X-XSRF-TOKEN,
 * o que impede outro site de fazer ações em nome de quem está logado.
 */
final class SessaoAdmin
{
    private const NOME_COOKIE = 'unida_sessao';
    private const TEMPO_OCIOSO = 2 * 3600;
    private const TEMPO_MAXIMO = 12 * 3600;

    public function __construct(private readonly bool $cookieSegura)
    {
    }

    public function entrar(int $pessoaId): void
    {
        $this->iniciar();
        session_regenerate_id(true);
        $agora = time();
        $_SESSION = [
            'pessoa_id' => $pessoaId,
            'inicio' => $agora,
            'ultimo_acesso' => $agora,
            'xsrf' => Tokens::novo(),
        ];
        $this->enviarCookieXsrf();
    }

    public function pessoaId(): ?int
    {
        // Sem cookie não há sessão; evita criar sessão vazia para visitante anônimo.
        if (!isset($_COOKIE[self::NOME_COOKIE])) {
            return null;
        }
        $this->iniciar();

        $id = $_SESSION['pessoa_id'] ?? null;
        if (!is_int($id)) {
            return null;
        }

        $agora = time();
        $ocioso = $agora - (int) ($_SESSION['ultimo_acesso'] ?? 0) > self::TEMPO_OCIOSO;
        $vencido = $agora - (int) ($_SESSION['inicio'] ?? 0) > self::TEMPO_MAXIMO;
        if ($ocioso || $vencido) {
            $this->sair();
            return null;
        }

        $_SESSION['ultimo_acesso'] = $agora;
        return $id;
    }

    public function validarXsrf(?string $recebido): void
    {
        $esperado = $_SESSION['xsrf'] ?? '';
        if (!is_string($esperado) || $esperado === '' || $recebido === null || !hash_equals($esperado, $recebido)) {
            throw new HttpException(403, 'Sua sessão expirou. Recarregue a página e tente de novo.');
        }
    }

    public function enviarCookieXsrf(): void
    {
        setcookie('XSRF-TOKEN', (string) ($_SESSION['xsrf'] ?? ''), [
            'path' => '/',
            'secure' => $this->cookieSegura,
            'httponly' => false,
            'samesite' => 'Strict',
        ]);
    }

    public function sair(): void
    {
        $this->iniciar();
        $_SESSION = [];
        $expirado = ['expires' => time() - 3600, 'secure' => $this->cookieSegura, 'samesite' => 'Strict'];
        setcookie(self::NOME_COOKIE, '', $expirado + ['path' => '/api', 'httponly' => true]);
        setcookie('XSRF-TOKEN', '', $expirado + ['path' => '/', 'httponly' => false]);
        session_destroy();
    }

    private function iniciar(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::TEMPO_MAXIMO);
        session_name(self::NOME_COOKIE);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/api',
            'secure' => $this->cookieSegura,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}
