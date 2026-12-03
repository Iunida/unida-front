<?php
declare(strict_types=1);

namespace Unida\Controllers;

use Unida\Http\Request;
use Unida\Http\Response;
use Unida\Services\EventosService;

final class ProgramacaoController
{
    public function __construct(private readonly EventosService $eventos)
    {
    }

    public function listar(Request $request): Response
    {
        return Response::json($this->eventos->listarDoMes($request->query['mes'] ?? null));
    }
}
