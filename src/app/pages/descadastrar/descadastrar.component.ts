import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, ViewChild, computed, inject, signal } from '@angular/core';
import { RouterLink } from '@angular/router';
import { ToastrService } from 'ngx-toastr';
import { TurnstileComponent } from '../../shared/components/turnstile/turnstile.component';
import { CadastroNoAparelho, CadastroService, ConfigPublica } from '../../shared/services/cadastro.service';
import { ConfirmacaoService } from '../../shared/services/confirmacao.service';
import { DadosService } from '../../shared/services/dados.service';
import { mascararTelefone, telefoneValido } from '../../shared/utils/telefone';

const TEXTOS = {
  pt: {
    titulo: 'Não quero mais receber mensagens',
    textoComCadastro: (nome: string) => `${nome}, aqui você pode parar de receber nossas mensagens ou apagar seu cadastro.`,
    textoSemCadastro: 'Digite o WhatsApp cadastrado e a gente para de mandar mensagens para ele.',
    pararMensagens: 'Parar de receber mensagens',
    apagarDados: 'Apagar meus dados',
    confirmarApagar: 'Apagar seu cadastro na Igreja Unida?',
    confirmarApagarTexto: 'Isso não pode ser desfeito.',
    confirmarApagarBotao: 'Apagar',
    cancelar: 'Cancelar',
    pronto: 'Pronto!',
    descadastrado: 'Se este número estiver cadastrado, ele não vai mais receber nossas mensagens.',
    apagado: 'Seus dados foram apagados. Se quiser voltar, é só se cadastrar de novo.',
    apagarSemCadastro: 'Para apagar seus dados, fale com a nossa equipe pelo WhatsApp (11) 94530-8006.',
    voltarSite: 'Voltar para o site',
    erroGenerico: 'Não conseguimos enviar agora. Confira sua internet e tente de novo.'
  },
  en: {
    titulo: "I don't want to receive messages anymore",
    textoComCadastro: (nome: string) => `${nome}, here you can stop receiving our messages or delete your registration.`,
    textoSemCadastro: "Type the registered WhatsApp number and we'll stop sending messages to it.",
    pararMensagens: 'Stop receiving messages',
    apagarDados: 'Delete my data',
    confirmarApagar: 'Delete your registration at Igreja Unida?',
    confirmarApagarTexto: 'This cannot be undone.',
    confirmarApagarBotao: 'Delete',
    cancelar: 'Cancel',
    pronto: 'Done!',
    descadastrado: 'If this number is registered, it will no longer receive our messages.',
    apagado: 'Your data has been deleted. If you want to come back, just register again.',
    apagarSemCadastro: 'To delete your data, talk to our team on WhatsApp +55 (11) 94530-8006.',
    voltarSite: 'Back to the website',
    erroGenerico: "We couldn't send it right now. Check your connection and try again."
  }
};

@Component({
  selector: 'app-descadastrar',
  standalone: true,
  imports: [RouterLink, TurnstileComponent],
  templateUrl: './descadastrar.component.html'
})
export class DescadastrarComponent implements OnInit {
  @ViewChild(TurnstileComponent) private turnstile?: TurnstileComponent;

  private dadosService = inject(DadosService);
  private cadastroService = inject(CadastroService);
  private toastService = inject(ToastrService);
  private confirmacao = inject(ConfirmacaoService);

  idiomaEN = this.dadosService.getIdioma();
  t = computed(() => this.idiomaEN() ? TEXTOS.en : TEXTOS.pt);

  cadastroNoAparelho = signal<CadastroNoAparelho | null>(null);
  telefone = signal('');
  config = signal<ConfigPublica | null>(null);
  turnstileToken = signal<string | null>(null);
  enviando = signal(false);
  resultado = signal<'descadastrado' | 'apagado' | null>(null);

  telefoneDaVez = computed(() => this.cadastroNoAparelho()?.telefone ?? this.telefone());
  podeEnviar = computed(() =>
    telefoneValido(this.telefoneDaVez()) && (!this.config()?.turnstileSiteKey || this.turnstileToken() !== null)
  );

  ngOnInit(): void {
    this.cadastroNoAparelho.set(this.cadastroService.getCadastroNoAparelho());
    this.cadastroService.getConfig().subscribe({
      next: config => this.config.set(config),
      error: () => this.config.set({ turnstileSiteKey: null, canalWhatsapp: null })
    });
  }

  digitarTelefone(evento: Event): void {
    const campo = evento.target as HTMLInputElement;
    campo.value = mascararTelefone(campo.value);
    this.telefone.set(campo.value);
  }

  pararMensagens(): void {
    if (!this.podeEnviar() || this.enviando()) {
      return;
    }
    this.enviando.set(true);
    this.cadastroService.descadastrar(this.telefoneDaVez(), this.turnstileToken()).subscribe({
      next: () => this.concluir('descadastrado'),
      error: (erro: HttpErrorResponse) => this.mostrarErro(erro)
    });
  }

  // Só aparece para quem se cadastrou neste celular: o token guardado aqui prova que o cadastro é da pessoa.
  async apagarDados(): Promise<void> {
    const cadastro = this.cadastroNoAparelho();
    if (!cadastro || this.enviando()) {
      return;
    }
    const t = this.t();
    const confirmado = await this.confirmacao.perguntar({
      titulo: t.confirmarApagar,
      mensagem: t.confirmarApagarTexto,
      confirmar: t.confirmarApagarBotao,
      cancelar: t.cancelar,
      perigo: true
    });
    if (!confirmado) {
      return;
    }
    this.enviando.set(true);
    this.cadastroService.apagarMeusDados(cadastro.token).subscribe({
      next: () => {
        this.cadastroService.esquecerCadastroNoAparelho();
        this.concluir('apagado');
      },
      error: (erro: HttpErrorResponse) => this.mostrarErro(erro)
    });
  }

  private concluir(resultado: 'descadastrado' | 'apagado'): void {
    this.enviando.set(false);
    this.resultado.set(resultado);
  }

  private mostrarErro(erro: HttpErrorResponse): void {
    this.enviando.set(false);
    this.turnstile?.reiniciar();
    this.toastService.error(erro.error?.erro ?? this.t().erroGenerico);
  }
}
