import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import copy from 'copy-to-clipboard';
import { ToastrService } from 'ngx-toastr';
import { Observable } from 'rxjs';
import { ConfirmacaoService } from '../../shared/services/confirmacao.service';
import { AdminAuthService } from '../services/admin-auth.service';
import { AdminPessoasService, PessoaAdmin } from '../services/admin-pessoas.service';

type FiltroTipo = 'todos' | 'visitante' | 'membro';
type FiltroDestaque = 'todos' | 'segunda' | 'terceira' | 'ja_veio';
type FiltroRecebe = 'todos' | 'programacao' | 'devocional';
type FiltroSituacao = 'ativos' | 'descadastrados' | 'todos';

interface Selo {
  texto: string;
  destaque: boolean;
}

interface LinkSenha {
  nome: string;
  whatsapp: string;
  link: string;
}

const COMO_CONHECEU: Record<string, string> = {
  amigo: 'Amigo ou família',
  instagram: 'Instagram',
  passando: 'Passando na rua',
  google: 'Google',
  outro: 'Outro'
};

// Busca sem diferenciar acento nem maiúscula ("joao" encontra "João").
function normalizar(texto: string): string {
  return texto.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

@Component({
  selector: 'app-cadastros',
  standalone: true,
  imports: [FormsModule],
  templateUrl: './cadastros.component.html',
  styleUrl: './cadastros.component.scss'
})
export class CadastrosComponent implements OnInit {
  private pessoasService = inject(AdminPessoasService);
  private auth = inject(AdminAuthService);
  private toastService = inject(ToastrService);
  private confirmacao = inject(ConfirmacaoService);

  usuario = this.auth.getUsuario();
  pessoas = signal<PessoaAdmin[]>([]);
  carregando = signal(true);
  processando = signal<number | null>(null);
  linkSenha = signal<LinkSenha | null>(null);

  busca = signal('');
  filtroTipo = signal<FiltroTipo>('todos');
  filtroDestaque = signal<FiltroDestaque>('todos');
  filtroRecebe = signal<FiltroRecebe>('todos');
  filtroSituacao = signal<FiltroSituacao>('ativos');

  filtradas = computed(() => {
    const termo = normalizar(this.busca());
    const digitos = this.busca().replace(/\D/g, '');

    return this.pessoas().filter(pessoa => {
      const buscaConfere = !termo
        || normalizar(pessoa.nome).includes(termo)
        || (digitos.length >= 3 && pessoa.whatsapp.includes(digitos));
      const tipoConfere = this.filtroTipo() === 'todos' || pessoa.tipo === this.filtroTipo();
      const recebeConfere = this.filtroRecebe() === 'todos'
        || (this.filtroRecebe() === 'programacao' ? pessoa.querProgramacao : pessoa.querDevocional);
      const situacaoConfere = this.filtroSituacao() === 'todos'
        || (this.filtroSituacao() === 'descadastrados') === pessoa.descadastrado;

      return buscaConfere && tipoConfere && recebeConfere && situacaoConfere && this.destaqueConfere(pessoa);
    });
  });

  // Quem pediu para não receber mensagens nunca entra no arquivo de contatos.
  contatosParaBaixar = computed(() => this.filtradas().filter(pessoa => !pessoa.descadastrado));

  resumo = computed(() => {
    const ativos = this.pessoas().filter(pessoa => !pessoa.descadastrado);
    return {
      total: ativos.length,
      visitantes: ativos.filter(pessoa => pessoa.tipo === 'visitante').length,
      membros: ativos.filter(pessoa => pessoa.tipo === 'membro').length,
      destaque: ativos.filter(pessoa => this.emDestaque(pessoa)).length
    };
  });

  ngOnInit(): void {
    this.carregar();
  }

  carregar(): void {
    this.pessoasService.getPessoas().subscribe({
      next: pessoas => {
        this.pessoas.set(pessoas);
        this.carregando.set(false);
      },
      error: (erro: HttpErrorResponse) => {
        this.carregando.set(false);
        this.mostrarErro(erro);
      }
    });
  }

  // 2ª e 3ª visita é a hora de chamar para um café ou um grupo.
  emDestaque(pessoa: PessoaAdmin): boolean {
    return pessoa.tipo === 'visitante' && (pessoa.visitas === 2 || pessoa.visitas === 3);
  }

  selos(pessoa: PessoaAdmin): Selo[] {
    const selos: Selo[] = [];
    if (pessoa.tipo === 'visitante') {
      const texto = pessoa.visitas === 0 ? 'Sem visita registrada'
        : pessoa.visitas <= 3 ? `${pessoa.visitas}ª visita`
        : `${pessoa.visitas} visitas`;
      selos.push({ texto, destaque: this.emDestaque(pessoa) });
    }
    if (pessoa.primeiraResposta === 'ja_veio') {
      selos.push({ texto: 'Já tinha vindo antes', destaque: false });
    }
    if (pessoa.isAdmin) {
      selos.push({ texto: 'Admin', destaque: false });
    }
    return selos;
  }

  comoConheceu(pessoa: PessoaAdmin): string {
    const opcao = pessoa.comoConheceu ? COMO_CONHECEU[pessoa.comoConheceu] ?? pessoa.comoConheceu : '';
    return [opcao, pessoa.comoConheceuTexto].filter(Boolean).join(' · ');
  }

  formatarData(iso: string | null): string {
    if (!iso) {
      return '—';
    }
    const [ano, mes, dia] = iso.split('-');
    return `${dia}/${mes}/${ano}`;
  }

  alterarTipo(pessoa: PessoaAdmin, tipo: PessoaAdmin['tipo']): void {
    this.executar(pessoa, this.pessoasService.alterarTipo(pessoa.id, tipo), `${pessoa.nome} agora é ${tipo}.`);
  }

  registrarVisita(pessoa: PessoaAdmin): void {
    this.executar(pessoa, this.pessoasService.registrarVisita(pessoa.id), `Visita de hoje registrada para ${pessoa.nome}.`);
  }

  async alternarAdmin(pessoa: PessoaAdmin, evento: Event): Promise<void> {
    const caixa = evento.target as HTMLInputElement;
    const tornarAdmin = caixa.checked;
    const confirmado = await this.confirmacao.perguntar(tornarAdmin
      ? {
          titulo: `Tornar ${pessoa.nome} admin?`,
          mensagem: 'A pessoa vai poder ver e alterar todos os cadastros.',
          confirmar: 'Tornar admin'
        }
      : { titulo: `Tirar o acesso de admin de ${pessoa.nome}?`, confirmar: 'Tirar acesso', perigo: true });

    if (!confirmado) {
      caixa.checked = !tornarAdmin;
      return;
    }

    this.processando.set(pessoa.id);
    this.pessoasService.definirAdmin(pessoa.id, tornarAdmin).subscribe({
      next: ({ link }) => {
        this.processando.set(null);
        if (link) {
          this.linkSenha.set({ nome: pessoa.nome, whatsapp: pessoa.whatsapp, link });
        } else {
          this.toastService.success(`${pessoa.nome} não é mais admin.`);
        }
        this.carregar();
      },
      error: (erro: HttpErrorResponse) => {
        caixa.checked = !tornarAdmin;
        this.processando.set(null);
        this.mostrarErro(erro);
      }
    });
  }

  gerarNovoLink(pessoa: PessoaAdmin): void {
    this.processando.set(pessoa.id);
    this.pessoasService.novoLinkSenha(pessoa.id).subscribe({
      next: ({ link }) => {
        this.processando.set(null);
        this.linkSenha.set({ nome: pessoa.nome, whatsapp: pessoa.whatsapp, link });
      },
      error: (erro: HttpErrorResponse) => {
        this.processando.set(null);
        this.mostrarErro(erro);
      }
    });
  }

  async remover(pessoa: PessoaAdmin): Promise<void> {
    const confirmado = await this.confirmacao.perguntar({
      titulo: `Apagar o cadastro de ${pessoa.nome}?`,
      mensagem: 'Isso não pode ser desfeito.',
      confirmar: 'Apagar',
      perigo: true
    });
    if (!confirmado) {
      return;
    }
    this.executar(pessoa, this.pessoasService.remover(pessoa.id), `Cadastro de ${pessoa.nome} apagado.`);
  }

  baixarContatos(): void {
    const ids = this.contatosParaBaixar().map(pessoa => pessoa.id);
    if (!ids.length) {
      return;
    }
    this.pessoasService.exportarContatos(ids).subscribe({
      next: arquivo => {
        const url = URL.createObjectURL(arquivo);
        const link = document.createElement('a');
        link.href = url;
        link.download = 'contatos-unida.vcf';
        link.click();
        URL.revokeObjectURL(url);
      },
      error: (erro: HttpErrorResponse) => this.mostrarErro(erro)
    });
  }

  copiarLink(link: string): void {
    copy(link);
    this.toastService.success('Link copiado!');
  }

  linkWhatsapp(dados: LinkSenha): string {
    const mensagem = `Olá, ${dados.nome.split(' ')[0]}! Você agora faz parte da equipe que cuida do site da Igreja Unida. `
      + `Crie sua senha por este link (vale por 24 horas e só funciona uma vez): ${dados.link}`;
    return `https://wa.me/${dados.whatsapp}?text=${encodeURIComponent(mensagem)}`;
  }

  private destaqueConfere(pessoa: PessoaAdmin): boolean {
    switch (this.filtroDestaque()) {
      case 'segunda': return pessoa.tipo === 'visitante' && pessoa.visitas === 2;
      case 'terceira': return pessoa.tipo === 'visitante' && pessoa.visitas === 3;
      case 'ja_veio': return pessoa.primeiraResposta === 'ja_veio';
      default: return true;
    }
  }

  private executar(pessoa: PessoaAdmin, pedido: Observable<unknown>, sucesso: string): void {
    this.processando.set(pessoa.id);
    pedido.subscribe({
      next: () => {
        this.processando.set(null);
        this.toastService.success(sucesso);
        this.carregar();
      },
      error: (erro: HttpErrorResponse) => {
        this.processando.set(null);
        this.mostrarErro(erro);
        this.carregar();
      }
    });
  }

  private mostrarErro(erro: HttpErrorResponse): void {
    if (erro.status !== 401) {
      this.toastService.error(erro.error?.erro ?? 'Não foi possível concluir agora. Tente de novo.');
    }
  }
}
