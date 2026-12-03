<?php
declare(strict_types=1);

namespace Unida\Services;

use Unida\Domain\Telefone;
use Unida\Domain\Texto;
use Unida\Http\HttpException;
use Unida\Infra\Database;
use Unida\Repositories\AuditoriaRepository;
use Unida\Repositories\PessoaRepository;
use Unida\Security\Tokens;

/** Fluxos públicos do QR Code: cadastro, visita, descadastro e exclusão pelo próprio celular. */
final class CadastroService
{
    public const VERSAO_CONSENTIMENTO = '2026-12';

    private const RESPOSTAS = ['primeira_vez', 'ja_veio', 'membro'];
    private const COMO_CONHECEU = ['amigo', 'instagram', 'passando', 'google', 'outro'];

    public function __construct(
        private readonly Database $db,
        private readonly PessoaRepository $pessoas,
        private readonly AuditoriaRepository $auditoria,
    ) {
    }

    /**
     * Cadastra uma pessoa nova e devolve o token deste celular.
     *
     * Se o telefone já existe, só registra a visita do dia e não mexe nos dados guardados.
     * A resposta é igual nos dois casos (com um token que, nesse caso, não vale nada),
     * para ninguém conseguir descobrir pelo formulário se um número está cadastrado na igreja.
     *
     * @param array<string, mixed> $dados
     */
    public function cadastrar(array $dados): string
    {
        $nome = Texto::limpar($dados['nome'] ?? null);
        if ($nome === null || Texto::tamanho($nome) < 2 || Texto::tamanho($nome) > 60) {
            throw new HttpException(400, 'Informe como podemos te chamar (de 2 a 60 letras).');
        }

        $telefone = $this->telefoneValido($dados['telefone'] ?? null);

        $resposta = $dados['primeiraVez'] ?? null;
        if (!in_array($resposta, self::RESPOSTAS, true)) {
            throw new HttpException(400, 'Conte pra gente se é sua primeira vez na Unida.');
        }

        [$dia, $mes] = $this->aniversario($dados['aniversarioDia'] ?? null, $dados['aniversarioMes'] ?? null);

        $comoConheceu = $dados['comoConheceu'] ?? null;
        if ($comoConheceu !== null && !in_array($comoConheceu, self::COMO_CONHECEU, true)) {
            throw new HttpException(400, 'Opção inválida em "como conheceu a Unida".');
        }
        $comoConheceuTexto = Texto::limpar($dados['comoConheceuTexto'] ?? null);
        if ($comoConheceuTexto !== null && Texto::tamanho($comoConheceuTexto) > 150) {
            throw new HttpException(400, 'O texto de como conheceu a Unida pode ter até 150 letras.');
        }

        if (($dados['aceite'] ?? false) !== true) {
            throw new HttpException(400, 'Para concluir, é preciso aceitar a Política de Privacidade.');
        }

        $token = Tokens::novo();

        $existente = $this->pessoas->buscarPorTelefone($telefone);
        if ($existente !== null) {
            $this->registrarVisitaSeVisitante($existente);
            return $token;
        }

        $tipo = $resposta === 'membro' ? 'membro' : 'visitante';
        $agora = date('Y-m-d H:i:s');

        try {
            $this->db->transacao(function () use ($nome, $telefone, $tipo, $resposta, $dia, $mes, $comoConheceu, $comoConheceuTexto, $dados, $agora, $token): void {
                $id = $this->pessoas->inserir([
                    'nome' => $nome,
                    'telefone' => $telefone,
                    'tipo' => $tipo,
                    'primeira_resposta' => $resposta,
                    'aniversario_dia' => $dia,
                    'aniversario_mes' => $mes,
                    'como_conheceu' => $comoConheceu,
                    'como_conheceu_texto' => $comoConheceuTexto,
                    'quer_devocional' => ($dados['querDevocional'] ?? false) === true ? 1 : 0,
                    'quer_programacao' => ($dados['querProgramacao'] ?? false) === true ? 1 : 0,
                    'consentimento_em' => $agora,
                    'consentimento_versao' => self::VERSAO_CONSENTIMENTO,
                    'token_dispositivo_hash' => Tokens::hash($token),
                    'is_admin' => 0,
                    'senha_hash' => null,
                    'criado_em' => $agora,
                ]);
                // Membro pode se cadastrar de casa, pelo link; visita só conta para visitante.
                if ($tipo === 'visitante') {
                    $this->pessoas->registrarVisita($id, 'qr', null);
                }
            });
        } catch (\PDOException $erro) {
            // Dois envios ao mesmo tempo com o mesmo número: o segundo vira só a visita do dia.
            if (!Database::ehDuplicado($erro)) {
                throw $erro;
            }
            $existente = $this->pessoas->buscarPorTelefone($telefone);
            if ($existente !== null) {
                $this->registrarVisitaSeVisitante($existente);
            }
        }

        return $token;
    }

    /** Volta de quem já se cadastrou neste celular: um toque e a visita do dia fica registrada. */
    public function registrarVisitaPorTelefone(mixed $telefoneInformado): void
    {
        $pessoa = $this->pessoas->buscarPorTelefone($this->telefoneValido($telefoneInformado));
        if ($pessoa !== null) {
            $this->registrarVisitaSeVisitante($pessoa);
        }
    }

    /** Para de mandar mensagens. Responde igual exista ou não o número, para não revelar quem é cadastrado. */
    public function descadastrar(mixed $telefoneInformado): void
    {
        $pessoa = $this->pessoas->buscarPorTelefone($this->telefoneValido($telefoneInformado));
        if ($pessoa === null || $pessoa['descadastrado_em'] !== null) {
            return;
        }
        $this->pessoas->atualizar((int) $pessoa['id'], ['descadastrado_em' => date('Y-m-d H:i:s')]);
        $this->auditoria->registrar(null, 'descadastro', (int) $pessoa['id']);
    }

    /**
     * Apaga os dados de quem se cadastrou neste celular. Só funciona com o token guardado
     * no próprio aparelho na hora do cadastro, então ninguém apaga o cadastro de outra pessoa.
     */
    public function apagarPeloDispositivo(string $token): void
    {
        if ($token === '' || strlen($token) > 100) {
            return;
        }
        $pessoa = $this->pessoas->buscarPorTokenDispositivo(Tokens::hash($token));
        // Admin sai pela área logada, para a igreja nunca ficar sem ninguém com acesso.
        if ($pessoa === null || (int) $pessoa['is_admin'] === 1) {
            return;
        }
        $this->pessoas->remover((int) $pessoa['id']);
        $this->auditoria->registrar(null, 'autoexclusao', (int) $pessoa['id']);
    }

    private function telefoneValido(mixed $telefoneInformado): string
    {
        $telefone = Telefone::normalizar($telefoneInformado);
        if ($telefone === null) {
            throw new HttpException(400, 'Informe um WhatsApp válido, com DDD.');
        }
        return $telefone;
    }

    /** @param array<string, mixed> $pessoa */
    private function registrarVisitaSeVisitante(array $pessoa): void
    {
        if ($pessoa['tipo'] === 'visitante') {
            $this->pessoas->registrarVisita((int) $pessoa['id'], 'qr', null);
        }
    }

    /** @return array{0: int|null, 1: int|null} */
    private function aniversario(mixed $dia, mixed $mes): array
    {
        if ($dia === null && $mes === null) {
            return [null, null];
        }
        $dia = filter_var($dia, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]]);
        $mes = filter_var($mes, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
        // 2024 é bissexto, então 29/02 vale.
        if ($dia === false || $mes === false || !checkdate($mes, $dia, 2024)) {
            throw new HttpException(400, 'Data de aniversário inválida.');
        }
        return [$dia, $mes];
    }
}
