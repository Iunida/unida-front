<?php
declare(strict_types=1);

namespace Unida\Controllers;

use Unida\Http\Request;
use Unida\Http\Response;
use Unida\Security\LimiteTentativas;
use Unida\Security\Tokens;
use Unida\Security\Turnstile;
use Unida\Services\CadastroService;

/** Rotas públicas usadas pela página do QR Code (/bemvindo) e pela página de descadastro. */
final class CadastroController
{
    // Alto de propósito: no Wi-Fi da igreja todo mundo sai pelo mesmo IP, e num domingo
    // dezenas de pessoas podem se cadastrar ao mesmo tempo. Contra robô quem segura é o Turnstile.
    private const CADASTROS_POR_HORA_POR_IP = 300;
    private const VISITAS_POR_HORA_POR_IP = 300;

    public function __construct(
        private readonly CadastroService $cadastros,
        private readonly Turnstile $turnstile,
        private readonly LimiteTentativas $limites,
        private readonly string $canalWhatsapp,
    ) {
    }

    public function config(): Response
    {
        return Response::json([
            'turnstileSiteKey' => $this->turnstile->siteKey(),
            'canalWhatsapp' => $this->canalWhatsapp !== '' ? $this->canalWhatsapp : null,
        ]);
    }

    public function cadastrar(Request $request): Response
    {
        $dados = $request->json();

        // Campo escondido na tela: pessoa de verdade deixa vazio, robô costuma preencher.
        // Respondemos como se tivesse dado certo para o robô não perceber.
        if (($dados['site'] ?? '') !== '') {
            return Response::json(['token' => Tokens::novo()]);
        }

        $this->limites->registrar('cadastro', $request->ip, self::CADASTROS_POR_HORA_POR_IP, 3600);
        $this->turnstile->validar($dados['turnstileToken'] ?? null, $request->ip);

        return Response::json(['token' => $this->cadastros->cadastrar($dados)]);
    }

    public function registrarVisita(Request $request): Response
    {
        $this->limites->registrar('visita', $request->ip, self::VISITAS_POR_HORA_POR_IP, 3600);
        $this->cadastros->registrarVisitaPorTelefone($request->json()['telefone'] ?? null);
        return Response::ok();
    }

    public function descadastrar(Request $request): Response
    {
        $dados = $request->json();
        $this->limites->registrar('descadastro', $request->ip, 30, 3600);
        $this->turnstile->validar($dados['turnstileToken'] ?? null, $request->ip);
        $this->cadastros->descadastrar($dados['telefone'] ?? null);
        return Response::ok();
    }

    public function apagarMeusDados(Request $request): Response
    {
        $this->limites->registrar('autoexclusao', $request->ip, 30, 3600);
        $this->cadastros->apagarPeloDispositivo((string) ($request->cabecalho('X-Dispositivo') ?? ''));
        return Response::ok();
    }
}
