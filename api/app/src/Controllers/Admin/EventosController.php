<?php
declare(strict_types=1);

namespace Unida\Controllers\Admin;

use Unida\Http\Request;
use Unida\Http\Response;
use Unida\Services\EventosService;

final class EventosController
{
    public function __construct(private readonly EventosService $eventos)
    {
    }

    public function listar(): Response
    {
        return Response::json($this->eventos->listarParaAdmin());
    }

    public function criar(Request $request, int $atorId): Response
    {
        return Response::json($this->eventos->criar($request->json(), $atorId), 201);
    }

    public function atualizar(Request $request, int $id, int $atorId): Response
    {
        return Response::json($this->eventos->atualizar($id, $request->json(), $atorId));
    }

    public function remover(int $id, int $atorId): Response
    {
        $this->eventos->remover($id, $atorId);
        return Response::ok();
    }
}
