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
      data: '2026-09-12T17:00:00',
      horarioPt: 'Sábado, dia 12, às 17h',
      horarioEn: 'Saturday, the 12th, at 5 PM',
      tituloPt: 'Estudo Bíblico',
      tituloEn: 'Bible Study',
      icone: 'bi-book-half'
    },
    {
      data: '2026-09-13T10:30:00',
      horarioPt: 'Domingo, dia 13, às 10h30',
      horarioEn: 'Sunday, the 13th, at 10:30 AM',
      tituloPt: 'Santa Ceia',
      tituloEn: 'Communion',
      icone: 'bi-cup-fill'
    },
    {
      data: '2026-09-19T19:30:00',
      horarioPt: 'Sábado, dia 19, às 19h30',
      horarioEn: 'Saturday, the 19th, at 7:30 PM',
      tituloPt: 'Hope',
      tituloEn: 'Hope',
      icone: 'bi-lightning-charge-fill'
    },
    {
      data: '2026-09-26T17:00:00',
      horarioPt: 'Sábado, dia 26, às 17h',
      horarioEn: 'Saturday, the 26th, at 5 PM',
      tituloPt: 'Estudo Bíblico',
      tituloEn: 'Bible Study',
      icone: 'bi-book-half'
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
