import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, ViewChild, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ToastrService } from 'ngx-toastr';
import { TurnstileComponent } from '../../shared/components/turnstile/turnstile.component';
import { CadastroNoAparelho, CadastroService, ConfigPublica, PrimeiraVez } from '../../shared/services/cadastro.service';
import { DadosService } from '../../shared/services/dados.service';
import { mascararTelefone, telefoneValido } from '../../shared/utils/telefone';
import { OPCOES_COMO_CONHECEU, TEXTOS_BEMVINDO } from './bemvindo.textos';

// Página aberta pelo QR Code dos bancos: cadastro em 5 passos curtos.
// Quem já se cadastrou neste celular vê só o botão de registrar a visita do dia.
@Component({
  selector: 'app-bemvindo',
  standalone: true,
  imports: [FormsModule, RouterLink, TurnstileComponent],
  templateUrl: './bemvindo.component.html',
  styleUrl: './bemvindo.component.scss'
})
export class BemvindoComponent implements OnInit {
  @ViewChild(TurnstileComponent) private turnstile?: TurnstileComponent;

  private dadosService = inject(DadosService);
  private cadastroService = inject(CadastroService);
  private toastService = inject(ToastrService);

  idiomaEN = this.dadosService.getIdioma();
  t = computed(() => this.idiomaEN() ? TEXTOS_BEMVINDO.en : TEXTOS_BEMVINDO.pt);

  readonly totalPassos = 5;
  readonly passos = [1, 2, 3, 4, 5];
  readonly dias = Array.from({ length: 31 }, (_, i) => i + 1);
  readonly opcoesComoConheceu = OPCOES_COMO_CONHECEU;

  passo = signal(1);
  voltando = signal(false);

  nome = signal('');
  telefone = signal('');
  primeiraVez = signal<PrimeiraVez | null>(null);
  aniversarioDia = signal<number | null>(null);
  aniversarioMes = signal<number | null>(null);
  comoConheceu = signal<string | null>(null);
  comoConheceuTexto = signal('');
  querProgramacao = signal(false);
  querDevocional = signal(false);
  aceite = signal(false);
  site = '';

  config = signal<ConfigPublica | null>(null);
  turnstileToken = signal<string | null>(null);
  enviando = signal(false);
  concluido = signal(false);

  cadastroNoAparelho = signal<CadastroNoAparelho | null>(null);
  visitaRegistrada = signal(false);

  aniversarioValido = computed(() => {
    const dia = this.aniversarioDia();
    const mes = this.aniversarioMes();
    if (dia === null && mes === null) {
      return true;
    }
    // 2024 é bissexto, então 29/02 vale.
    return dia !== null && mes !== null && new Date(2024, mes - 1, dia).getMonth() === mes - 1;
  });

  podeAvancar = computed(() => {
    switch (this.passo()) {
      case 1: return this.nome().trim().length >= 2;
      case 2: return telefoneValido(this.telefone());
      case 3: return this.primeiraVez() !== null;
      case 4: return this.aniversarioValido();
      default: return this.aceite() && (!this.config()?.turnstileSiteKey || this.turnstileToken() !== null);
    }
  });

  progresso = computed(() => (this.passo() - 1) / (this.totalPassos - 1) * 100);

  primeiroNome = computed(() => {
    const nome = this.cadastroNoAparelho()?.nome ?? this.nome();
    return nome.trim().split(' ')[0];
  });

  tituloFinal = computed(() => this.t().tituloFinal[this.primeiraVez() ?? 'primeira_vez'](this.primeiroNome()));

  ngOnInit(): void {
    this.cadastroNoAparelho.set(this.cadastroService.getCadastroNoAparelho());
    this.cadastroService.getConfig().subscribe({
      next: config => this.config.set(config),
      error: () => this.config.set({ turnstileSiteKey: null, canalWhatsapp: null })
    });
  }

  avancar(): void {
    if (!this.podeAvancar() || this.enviando()) {
      return;
    }
    if (this.passo() === this.totalPassos) {
      this.enviar();
      return;
    }
    this.voltando.set(false);
    this.passo.update(passo => passo + 1);
    this.focarCampo();
  }

  voltar(): void {
    if (this.passo() > 1) {
      this.voltando.set(true);
      this.passo.update(passo => passo - 1);
      this.focarCampo();
    }
  }

  // Um toque já responde e avança: menos um botão para quem tem dificuldade com celular.
  escolherPrimeiraVez(valor: PrimeiraVez): void {
    this.primeiraVez.set(valor);
    setTimeout(() => this.avancar(), 250);
  }

  digitarTelefone(evento: Event): void {
    const campo = evento.target as HTMLInputElement;
    const mascarado = mascararTelefone(campo.value);
    campo.value = mascarado;
    this.telefone.set(mascarado);
  }

  escolherComoConheceu(valor: string): void {
    this.comoConheceu.set(this.comoConheceu() === valor ? null : valor);
  }

  registrarVisita(): void {
    const cadastro = this.cadastroNoAparelho();
    if (!cadastro || this.enviando()) {
      return;
    }
    this.enviando.set(true);
    this.cadastroService.registrarVisita(cadastro.telefone).subscribe({
      next: () => {
        this.enviando.set(false);
        this.visitaRegistrada.set(true);
      },
      error: (erro: HttpErrorResponse) => this.mostrarErro(erro)
    });
  }

  naoSouEu(): void {
    this.cadastroService.esquecerCadastroNoAparelho();
    this.cadastroNoAparelho.set(null);
  }

  private enviar(): void {
    const primeiraVez = this.primeiraVez();
    if (!primeiraVez) {
      return;
    }
    this.enviando.set(true);

    this.cadastroService.cadastrar({
      nome: this.nome().trim(),
      telefone: this.telefone(),
      primeiraVez,
      aniversarioDia: this.aniversarioDia(),
      aniversarioMes: this.aniversarioMes(),
      comoConheceu: this.comoConheceu(),
      comoConheceuTexto: this.comoConheceuTexto().trim() || null,
      querProgramacao: this.querProgramacao(),
      querDevocional: this.querDevocional(),
      aceite: this.aceite(),
      turnstileToken: this.turnstileToken(),
      site: this.site
    }).subscribe({
      next: ({ token }) => {
        this.cadastroService.salvarCadastroNoAparelho({
          nome: this.nome().trim(),
          telefone: this.telefone(),
          tipo: primeiraVez === 'membro' ? 'membro' : 'visitante',
          token
        });
        this.enviando.set(false);
        this.concluido.set(true);
        window.scrollTo({ top: 0, behavior: 'smooth' });
      },
      error: (erro: HttpErrorResponse) => {
        this.turnstile?.reiniciar();
        this.mostrarErro(erro);
      }
    });
  }

  private mostrarErro(erro: HttpErrorResponse): void {
    this.enviando.set(false);
    this.toastService.error(erro.error?.erro ?? this.t().erroGenerico);
  }

  // No celular, focar o campo já abre o teclado certo (o numérico, no passo do WhatsApp).
  private focarCampo(): void {
    const campo = this.passo() === 1 ? 'nome' : this.passo() === 2 ? 'telefone' : null;
    if (campo) {
      setTimeout(() => document.getElementById(campo)?.focus(), 350);
    }
  }
}
