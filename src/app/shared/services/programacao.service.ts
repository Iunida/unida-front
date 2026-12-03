import { HttpClient } from '@angular/common/http';
import { Injectable, computed, inject, signal } from '@angular/core';

export interface ItemProgramacao {
  data: string;
  horarioPt: string;
  horarioEn: string;
  tituloPt: string;
  tituloEn: string;
  icone: string;
  link?: string;
}

@Injectable({
  providedIn: 'root'
})
export class ProgramacaoService {
  private http = inject(HttpClient);

  // A programação vem da API e é cadastrada na área logada (/admin/programacao).
  // A API devolve os eventos do mês atual, então o site vira o mês sozinho.
  private programacoes = signal<ItemProgramacao[]>([]);
  private carregando = false;
  private carregado = false;

  // "data" é usada só pra calcular o próximo evento; o texto exibido é horarioPt/horarioEn.
  private proximoEvento = computed(() => {
    const agora = new Date();
    return [...this.programacoes()]
      .filter(item => new Date(item.data) >= agora)
      .sort((a, b) => new Date(a.data).getTime() - new Date(b.data).getTime())[0];
  });

  getProgramacoes() {
    return this.programacoes.asReadonly();
  }

  getProximoEvento() {
    return this.proximoEvento;
  }

  carregar(): void {
    if (this.carregado || this.carregando) {
      return;
    }
    this.carregando = true;
    this.http.get<{ itens: ItemProgramacao[] }>('/api/programacao').subscribe({
      next: resposta => {
        this.programacoes.set(resposta.itens);
        this.carregado = true;
        this.carregando = false;
      },
      error: () => {
        this.carregando = false;
      }
    });
  }
}
