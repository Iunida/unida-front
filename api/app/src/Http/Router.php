<?php
declare(strict_types=1);

namespace Unida\Http;

final class Router
{
    /** @var list<array{string, string, callable(Request, array<string, int>): Response}> */
    private array $rotas = [];

    /**
     * Registra uma rota. Parâmetros entre chaves, como /pessoas/{id}, só aceitam números.
     *
     * @param callable(Request, array<string, int>): Response $acao
     */
    public function adicionar(string $metodo, string $padrao, callable $acao): void
    {
        $partes = preg_split('#(\{\w+\})#', $padrao, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $regex = '';
        foreach ($partes as $parte) {
            $regex .= preg_match('#^\{(\w+)\}$#', $parte, $m)
                ? '(?P<' . $m[1] . '>\d{1,10})'
                : preg_quote($parte, '#');
        }

        $this->rotas[] = [$metodo, '#^' . $regex . '$#', $acao];
    }

    public function despachar(Request $request): Response
    {
        $caminhoExiste = false;

        foreach ($this->rotas as [$metodo, $regex, $acao]) {
            if (!preg_match($regex, $request->caminho, $encontrados)) {
                continue;
            }
            $caminhoExiste = true;
            if ($metodo !== $request->metodo) {
                continue;
            }

            $parametros = [];
            foreach ($encontrados as $nome => $valor) {
                if (is_string($nome)) {
                    $parametros[$nome] = (int) $valor;
                }
            }
            return $acao($request, $parametros);
        }

        throw $caminhoExiste
            ? new HttpException(405, 'Método não permitido.')
            : new HttpException(404, 'Rota não encontrada.');
    }
}
