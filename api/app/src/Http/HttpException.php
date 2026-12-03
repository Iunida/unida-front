<?php
declare(strict_types=1);

namespace Unida\Http;

/** Erro esperado: a mensagem vai para quem chamou a API, então precisa ser amigável. */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $mensagem)
    {
        parent::__construct($mensagem);
    }
}
