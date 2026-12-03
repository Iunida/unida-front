<?php
declare(strict_types=1);

namespace Unida\Controllers\Admin;

use Unida\Http\Request;
use Unida\Http\Response;
use Unida\Security\SessaoAdmin;
use Unida\Services\AutenticacaoService;

final class AutenticacaoController
{
    public function __construct(
        private readonly AutenticacaoService $autenticacao,
        private readonly SessaoAdmin $sessao,
    ) {
    }

    public function entrar(Request $request): Response
    {
        $dados = $request->json();
        return Response::json($this->autenticacao->entrar($dados['telefone'] ?? null, $dados['senha'] ?? null, $request->ip));
    }

    public function sair(): Response
    {
        $this->autenticacao->sair();
        return Response::ok();
    }

    /** @param array<string, mixed> $ator */
    public function eu(array $ator): Response
    {
        // Renova o cookie XSRF a cada carregamento da área logada (ele some se o navegador limpar cookies).
        $this->sessao->enviarCookieXsrf();
        return Response::json(['id' => (int) $ator['id'], 'nome' => $ator['nome']]);
    }

    public function primeiroAcessoDisponivel(): Response
    {
        return Response::json(['disponivel' => $this->autenticacao->primeiroAcessoDisponivel()]);
    }

    public function primeiroAcesso(Request $request): Response
    {
        $this->autenticacao->primeiroAcesso($request->json(), $request->ip);
        return Response::ok();
    }

    public function criarSenha(Request $request): Response
    {
        $dados = $request->json();
        $this->autenticacao->criarSenha($dados['token'] ?? null, $dados['senha'] ?? null, $request->ip);
        return Response::ok();
    }
}
