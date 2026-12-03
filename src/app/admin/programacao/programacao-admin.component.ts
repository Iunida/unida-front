import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ToastrService } from 'ngx-toastr';
import { ConfirmacaoService } from '../../shared/services/confirmacao.service';
import { AdminEventosService, DadosEvento, EventoAdmin } from '../services/admin-eventos.service';

// Mesma lista que a API aceita (EventosService::ICONES).
const ICONES_EVENTO = [
  { classe: 'bi-calendar-event', rotulo: 'Evento' },
  { classe: 'bi-cup-fill', rotulo: 'Santa Ceia' },
  { classe: 'bi-droplet-fill', rotulo: 'Batismo' },
  { classe: 'bi-star-fill', rotulo: 'Especial' },
  { classe: 'bi-gift-fill', rotulo: 'Celebração' },
  { classe: 'bi-book-half', rotulo: 'Estudo' },
  { classe: 'bi-people-fill', rotulo: 'Comunhão' },
  { classe: 'bi-lightning-charge-fill', rotulo: 'Jovens' },
  { classe: 'bi-heart-fill', rotulo: 'Evangelismo' },
  { classe: 'bi-shop', rotulo: 'Bazar' },
  { classe: 'bi-ticket-perforated-fill', rotulo: 'Teatro' },
  { classe: 'bi-music-note-beamed', rotulo: 'Louvor' },
  { classe: 'bi-mic-fill', rotulo: 'Pregação' },
  { classe: 'bi-balloon-fill', rotulo: 'Crianças' },
  { classe: 'bi-globe-americas', rotulo: 'Missões' },
  { classe: 'bi-house-heart-fill', rotulo: 'Família' },
  { classe: 'bi-cup-hot-fill', rotulo: 'Café' },
  { classe: 'bi-sun-fill', rotulo: 'Manhã' }
];

const PAGINAS_DO_SITE = [
  { valor: '', rotulo: 'Nenhuma' },
  { valor: '/quem-somos', rotulo: 'Quem somos' },
  { valor: '/ministerios', rotulo: 'Ministérios' },
  { valor: '/galeria', rotulo: 'Galeria' },
  { valor: '/contribua', rotulo: 'Contribua' },
  { valor: '/contato', rotulo: 'Contato' }
];

const DIAS_DA_SEMANA = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];

interface GrupoDoMes {
  mes: string;
  eventos: EventoAdmin[];
}

function eventoVazio(): DadosEvento {
  return { data: '', hora: '10:30', diaInteiro: false, tituloPt: '', tituloEn: '', icone: 'bi-calendar-event', link: '', lembrarVespera: false };
}

function agruparPorMes(eventos: EventoAdmin[]): GrupoDoMes[] {
  const grupos: GrupoDoMes[] = [];
  for (const evento of eventos) {
    const [ano, mes] = evento.data.split('-').map(Number);
    const nome = new Date(ano, mes - 1, 1).toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
    const rotulo = nome.charAt(0).toUpperCase() + nome.slice(1);
    const grupo = grupos.find(g => g.mes === rotulo);
    if (grupo) {
      grupo.eventos.push(evento);
    } else {
      grupos.push({ mes: rotulo, eventos: [evento] });
    }
  }
  return grupos;
}

@Component({
  selector: 'app-programacao-admin',
  standalone: true,
  imports: [FormsModule],
  templateUrl: './programacao-admin.component.html',
  styleUrl: './programacao-admin.component.scss'
})
export class ProgramacaoAdminComponent implements OnInit {
  private eventosService = inject(AdminEventosService);
  private toastService = inject(ToastrService);
  private confirmacao = inject(ConfirmacaoService);

  readonly icones = ICONES_EVENTO;
  readonly paginas = PAGINAS_DO_SITE;

  eventos = signal<EventoAdmin[]>([]);
  destinatarios = signal(0);
  precoMensagem = signal(0);
  carregando = signal(true);
  salvando = signal(false);
  mostrarPassados = signal(false);

  formAberto = signal(false);
  editandoId = signal<number | null>(null);
  form: DadosEvento = eventoVazio();

  proximos = computed(() => agruparPorMes(this.eventos().filter(evento => !evento.passado)));
  passados = computed(() => this.eventos().filter(evento => evento.passado).reverse());
  custoLembrete = computed(() =>
    (this.destinatarios() * this.precoMensagem()).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' })
  );

  ngOnInit(): void {
    this.carregar();
  }

  carregar(): void {
    this.eventosService.getEventos().subscribe({
      next: lista => {
        this.eventos.set(lista.eventos);
        this.destinatarios.set(lista.destinatarios);
        this.precoMensagem.set(lista.precoMensagem);
        this.carregando.set(false);
      },
      error: (erro: HttpErrorResponse) => {
        this.carregando.set(false);
        this.mostrarErro(erro);
      }
    });
  }

  novo(): void {
    this.form = eventoVazio();
    this.editandoId.set(null);
    this.formAberto.set(true);
  }

  editar(evento: EventoAdmin): void {
    this.form = {
      data: evento.data,
      hora: evento.hora,
      diaInteiro: evento.diaInteiro,
      tituloPt: evento.tituloPt,
      tituloEn: evento.tituloEn ?? '',
      icone: evento.icone,
      link: evento.link ?? '',
      lembrarVespera: evento.lembrarVespera
    };
    this.editandoId.set(evento.id);
    this.formAberto.set(true);
  }

  fechar(): void {
    this.formAberto.set(false);
  }

  // Mesmo texto que a API monta para o site (HorarioEvento.php).
  previaHorario(): string {
    if (!this.form.data) {
      return '';
    }
    const [ano, mes, dia] = this.form.data.split('-').map(Number);
    const texto = `${DIAS_DA_SEMANA[new Date(ano, mes - 1, dia).getDay()]}, dia ${dia}`;
    if (this.form.diaInteiro || !this.form.hora) {
      return texto;
    }
    const [hora, minutos] = this.form.hora.split(':');
    return `${texto}, às ${Number(hora)}h${minutos === '00' ? '' : minutos}`;
  }

  podeSalvar(): boolean {
    const horaValida = this.form.diaInteiro || /^\d{2}:\d{2}$/.test(this.form.hora ?? '');
    return this.form.data !== '' && this.form.tituloPt.trim() !== '' && horaValida;
  }

  salvar(): void {
    if (!this.podeSalvar() || this.salvando()) {
      return;
    }
    // Evento de dia inteiro vai sem hora: a API usa 9h só para achar o "próximo evento".
    const dados: DadosEvento = { ...this.form, hora: this.form.diaInteiro ? null : this.form.hora };
    const id = this.editandoId();
    const pedido = id ? this.eventosService.atualizar(id, dados) : this.eventosService.criar(dados);

    this.salvando.set(true);
    pedido.subscribe({
      next: () => {
        this.salvando.set(false);
        this.formAberto.set(false);
        this.toastService.success(id ? 'Evento atualizado. O site já mostra a mudança.' : 'Evento criado. Ele já aparece no site.');
        this.carregar();
      },
      error: (erro: HttpErrorResponse) => {
        this.salvando.set(false);
        this.mostrarErro(erro);
      }
    });
  }

  async remover(evento: EventoAdmin): Promise<void> {
    const confirmado = await this.confirmacao.perguntar({
      titulo: `Excluir "${evento.tituloPt}"?`,
      mensagem: 'Ele sai do site na hora.',
      confirmar: 'Excluir',
      perigo: true
    });
    if (!confirmado) {
      return;
    }
    this.eventosService.remover(evento.id).subscribe({
      next: () => {
        this.toastService.success('Evento excluído.');
        this.carregar();
      },
      error: (erro: HttpErrorResponse) => this.mostrarErro(erro)
    });
  }

  private mostrarErro(erro: HttpErrorResponse): void {
    if (erro.status !== 401) {
      this.toastService.error(erro.error?.erro ?? 'Não foi possível concluir agora. Tente de novo.');
    }
  }
}
