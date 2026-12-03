<?php
declare(strict_types=1);

namespace Unida\Controllers\Admin;

use Unida\Http\Request;
use Unida\Http\Response;
use Unida\Services\PessoasService;

final class PessoasController
{
    public function __construct(private readonly PessoasService $pessoas)
    {
    }

    public function listar(): Response
    {
        return Response::json($this->pessoas->listar());
    }

    public function alterarTipo(Request $request, int $id, int $atorId): Response
    {
        $this->pessoas->alterarTipo($id, $request->json()['tipo'] ?? null, $atorId);
        return Response::ok();
    }

    public function registrarVisita(int $id, int $atorId): Response
    {
        $this->pessoas->registrarVisita($id, $atorId);
        return Response::ok();
    }

    public function definirAdmin(Request $request, int $id, int $atorId): Response
    {
        return Response::json($this->pessoas->definirAdmin($id, $request->json()['admin'] ?? null, $atorId));
    }

    public function novoLinkSenha(int $id, int $atorId): Response
    {
        return Response::json($this->pessoas->novoLinkSenha($id, $atorId));
    }

    public function remover(int $id, int $atorId): Response
    {
        $this->pessoas->remover($id, $atorId);
        return Response::ok();
    }

    public function exportarContatos(Request $request, int $atorId): Response
    {
        $vcard = $this->pessoas->exportarContatos($request->json()['ids'] ?? null, $atorId);
        return Response::arquivo($vcard, 'text/vcard; charset=utf-8', 'contatos-unida.vcf');
    }
}
