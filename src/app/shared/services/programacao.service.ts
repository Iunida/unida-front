import { Injectable } from '@angular/core';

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

  // Atualize esta lista todo mês — nenhum componente/HTML precisa mudar.
  // "data" é usada só pra calcular o próximo evento e ordenar; o texto exibido é horarioPt/horarioEn.
  private programacoes: ItemProgramacao[] = [
    {
      data: '2026-12-05T09:00:00',
      horarioPt: 'Sábado, dia 5',
      horarioEn: 'Saturday, the 5th',
      tituloPt: 'Festa Ágape e Batismo - Santa Branca/SP',
      tituloEn: 'Agape Feast and Baptism - Santa Branca/SP',
      icone: 'bi-droplet-fill'
    },
    {
      data: '2026-12-13T10:30:00',
      horarioPt: 'Domingo, dia 13, às 10h30',
      horarioEn: 'Sunday, the 13th, at 10:30 AM',
      tituloPt: 'Santa Ceia',
      tituloEn: 'Holy Communion',
      icone: 'bi-cup-fill'
    },
    {
      data: '2026-12-20T10:30:00',
      horarioPt: 'Domingo, dia 20, às 10h30',
      horarioEn: 'Sunday, the 20th, at 10:30 AM',
      tituloPt: 'Especial de Natal - O REI MAIOR',
      tituloEn: 'Christmas Special - THE GREATEST KING',
      icone: 'bi-star-fill'
    },
    {
      data: '2026-12-27T10:30:00',
      horarioPt: 'Domingo, dia 27, às 10h30',
      horarioEn: 'Sunday, the 27th, at 10:30 AM',
      tituloPt: 'Culto Conta a Bênção',
      tituloEn: 'Count the Blessings Service',
      icone: 'bi-gift-fill'
    }
  ];

  getProgramacoes(): ItemProgramacao[] {
    return this.programacoes;
  }

  getProximoEvento(): ItemProgramacao | undefined {
    const agora = new Date();
    return [...this.programacoes]
      .filter(item => new Date(item.data) >= agora)
      .sort((a, b) => new Date(a.data).getTime() - new Date(b.data).getTime())[0];
  }
}
