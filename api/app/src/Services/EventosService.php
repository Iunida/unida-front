<?php
declare(strict_types=1);

namespace Unida\Services;

use DateTimeImmutable;
use Unida\Domain\HorarioEvento;
use Unida\Domain\Texto;
use Unida\Http\HttpException;
use Unida\Repositories\AuditoriaRepository;
use Unida\Repositories\EventoRepository;
use Unida\Repositories\PessoaRepository;

/** Programação: o site lê daqui e a área logada cadastra os eventos. */
final class EventosService
{
    public const ICONES = [
        'bi-calendar-event', 'bi-cup-fill', 'bi-droplet-fill', 'bi-star-fill', 'bi-gift-fill',
        'bi-book-half', 'bi-people-fill', 'bi-lightning-charge-fill', 'bi-heart-fill', 'bi-shop',
        'bi-ticket-perforated-fill', 'bi-music-note-beamed', 'bi-mic-fill', 'bi-balloon-fill',
        'bi-globe-americas', 'bi-house-heart-fill', 'bi-cup-hot-fill', 'bi-sun-fill',
    ];

    // Evento de dia inteiro não tem horário na tela, mas o site precisa de um para achar o "próximo".
    private const HORA_PADRAO_DIA_INTEIRO = '09:00';

    public function __construct(
        private readonly EventoRepository $eventos,
        private readonly PessoaRepository $pessoas,
        private readonly AuditoriaRepository $auditoria,
        private readonly float $precoMensagem,
    ) {
    }

    /**
     * Eventos de um mês, no mesmo formato que o site já usava (ItemProgramacao).
     *
     * @return array{mes: string, itens: list<array<string, mixed>>}
     */
    public function listarDoMes(mixed $mes): array
    {
        if ($mes === null || $mes === '') {
            $mes = date('Y-m');
        }
        if (!is_string($mes) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes)) {
            throw new HttpException(400, 'Mês inválido.');
        }
        $inicio = new DateTimeImmutable($mes . '-01 00:00:00');
        $fim = $inicio->modify('first day of next month');

        $eventos = $this->eventos->listarEntre($inicio->format('Y-m-d H:i:s'), $fim->format('Y-m-d H:i:s'));

        return ['mes' => $mes, 'itens' => array_map(fn (array $e): array => $this->paraSite($e), $eventos)];
    }

    /** @return array{eventos: list<array<string, mixed>>, destinatarios: int, precoMensagem: float} */
    public function listarParaAdmin(): array
    {
        $desde = (new DateTimeImmutable('first day of last month'))->format('Y-m-d 00:00:00');
        $hoje = date('Y-m-d');

        return [
            'eventos' => array_map(fn (array $e): array => $this->paraAdmin($e, $hoje), $this->eventos->listarDesde($desde)),
            'destinatarios' => $this->pessoas->contarDestinatariosProgramacao(),
            'precoMensagem' => $this->precoMensagem,
        ];
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public function criar(array $dados, int $atorId): array
    {
        $id = $this->eventos->inserir($this->validar($dados));
        $this->auditoria->registrar($atorId, 'criou-evento', $id);
        return $this->paraAdmin($this->exigirEvento($id), date('Y-m-d'));
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    public function atualizar(int $id, array $dados, int $atorId): array
    {
        $this->exigirEvento($id);
        $this->eventos->atualizar($id, $this->validar($dados));
        $this->auditoria->registrar($atorId, 'alterou-evento', $id);
        return $this->paraAdmin($this->exigirEvento($id), date('Y-m-d'));
    }

    public function remover(int $id, int $atorId): void
    {
        $this->exigirEvento($id);
        $this->eventos->remover($id);
        $this->auditoria->registrar($atorId, 'removeu-evento', $id);
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    private function validar(array $dados): array
    {
        $data = $dados['data'] ?? null;
        if (!is_string($data) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $partes)
            || !checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
            throw new HttpException(400, 'Informe a data do evento.');
        }

        $diaInteiro = ($dados['diaInteiro'] ?? false) === true;
        $hora = $dados['hora'] ?? null;
        $horaValida = is_string($hora) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1;
        if (!$diaInteiro && !$horaValida) {
            throw new HttpException(400, 'Informe o horário do evento (ou marque "dia inteiro").');
        }
        if ($diaInteiro && !$horaValida) {
            $hora = self::HORA_PADRAO_DIA_INTEIRO;
        }

        $tituloPt = Texto::limpar($dados['tituloPt'] ?? null);
        if ($tituloPt === null || Texto::tamanho($tituloPt) > 120) {
            throw new HttpException(400, 'Informe o nome do evento (até 120 letras).');
        }
        $tituloEn = Texto::limpar($dados['tituloEn'] ?? null);
        if ($tituloEn !== null && Texto::tamanho($tituloEn) > 120) {
            throw new HttpException(400, 'O nome em inglês pode ter até 120 letras.');
        }

        $icone = $dados['icone'] ?? null;
        if (!in_array($icone, self::ICONES, true)) {
            throw new HttpException(400, 'Escolha um ícone da lista.');
        }

        // Só links para páginas do próprio site (ex.: /ministerios).
        $link = Texto::limpar($dados['link'] ?? null);
        if ($link !== null && (strlen($link) > 100 || !preg_match('#^/[a-z0-9\-/]*$#', $link))) {
            throw new HttpException(400, 'O link precisa ser uma página do site, como /ministerios.');
        }

        return [
            'inicio' => $data . ' ' . $hora . ':00',
            'dia_inteiro' => $diaInteiro ? 1 : 0,
            'titulo_pt' => $tituloPt,
            'titulo_en' => $tituloEn,
            'icone' => $icone,
            'link' => $link,
            'lembrar_vespera' => ($dados['lembrarVespera'] ?? false) === true ? 1 : 0,
        ];
    }

    /**
     * @param array<string, mixed> $evento
     * @return array<string, mixed>
     */
    private function paraSite(array $evento): array
    {
        $inicio = new DateTimeImmutable((string) $evento['inicio']);
        $diaInteiro = (int) $evento['dia_inteiro'] === 1;

        $item = [
            'data' => $inicio->format('Y-m-d\TH:i:s'),
            'horarioPt' => HorarioEvento::pt($inicio, $diaInteiro),
            'horarioEn' => HorarioEvento::en($inicio, $diaInteiro),
            'tituloPt' => $evento['titulo_pt'],
            'tituloEn' => $evento['titulo_en'] ?? $evento['titulo_pt'],
            'icone' => $evento['icone'],
        ];
        if ($evento['link'] !== null) {
            $item['link'] = $evento['link'];
        }
        return $item;
    }

    /**
     * @param array<string, mixed> $evento
     * @return array<string, mixed>
     */
    private function paraAdmin(array $evento, string $hoje): array
    {
        $inicio = new DateTimeImmutable((string) $evento['inicio']);
        $diaInteiro = (int) $evento['dia_inteiro'] === 1;

        return [
            'id' => (int) $evento['id'],
            'data' => $inicio->format('Y-m-d'),
            'hora' => $inicio->format('H:i'),
            'diaInteiro' => $diaInteiro,
            'tituloPt' => $evento['titulo_pt'],
            'tituloEn' => $evento['titulo_en'],
            'icone' => $evento['icone'],
            'link' => $evento['link'],
            'lembrarVespera' => (int) $evento['lembrar_vespera'] === 1,
            'horarioPt' => HorarioEvento::pt($inicio, $diaInteiro),
            'passado' => $inicio->format('Y-m-d') < $hoje,
        ];
    }

    /** @return array<string, mixed> */
    private function exigirEvento(int $id): array
    {
        $evento = $this->eventos->buscar($id);
        if ($evento === null) {
            throw new HttpException(404, 'Evento não encontrado.');
        }
        return $evento;
    }
}
