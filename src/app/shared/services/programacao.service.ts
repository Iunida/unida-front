import { Injectable } from '@angular/core';

export interface ItemProgramacao {
  data: string;
  horarioPt: string;
  horarioEn: string;
  tituloPt: string;
  tituloEn: string;
  icone: string;
}

@Injectable({
  providedIn: 'root'
})
export class ProgramacaoService {

  // Atualize esta lista todo mês — nenhum componente/HTML precisa mudar.
  // "data" é usada só pra calcular o próximo evento e ordenar; o texto exibido é horarioPt/horarioEn.
  private programacoes: ItemProgramacao[] = [
    {
      data: '2026-08-08T17:00:00',
      horarioPt: 'Sábado, dia 8, às 17h',
      horarioEn: 'Saturday, the 8th, at 5 PM',
      tituloPt: 'Estudo Bíblico',
      tituloEn: 'Bible Study',
      icone: 'bi-book-half'
    },
    {
      data: '2026-08-08T19:30:00',
      horarioPt: 'Sábado, dia 8, às 19h30',
      horarioEn: 'Saturday, the 8th, at 7:30 PM',
      tituloPt: 'Hope',
      tituloEn: 'Hope',
      icone: 'bi-lightning-charge-fill'
    },
    {
      data: '2026-08-09T10:30:00',
      horarioPt: 'Domingo, dia 9, às 10h30',
      horarioEn: 'Sunday, the 9th, at 10:30 AM',
      tituloPt: 'Santa Ceia e Homenagem aos Pais',
      tituloEn: 'Communion & Father’s Day Tribute',
      icone: 'bi-cup-fill'
    },
    {
      data: '2026-08-15T15:00:00',
      horarioPt: 'Sábado, dia 15, às 15h',
      horarioEn: 'Saturday, the 15th, at 3 PM',
      tituloPt: 'Encontro com a Família',
      tituloEn: 'Family Gathering',
      icone: 'bi-people-fill'
    },
    {
      data: '2026-08-17T00:00:00',
      horarioPt: 'De 17 a 23 de agosto',
      horarioEn: 'August 17th to 23rd',
      tituloPt: 'Semana Missionária - África do Sul',
      tituloEn: 'Missionary Week - South Africa',
      icone: 'bi-globe'
    },
    {
      data: '2026-08-22T19:00:00',
      horarioPt: 'Sábado, dia 22, às 19h',
      horarioEn: 'Saturday, the 22nd, at 7 PM',
      tituloPt: 'Aviva Jovem',
      tituloEn: 'Aviva Youth',
      icone: 'bi-fire'
    },
    {
      data: '2026-08-29T17:00:00',
      horarioPt: 'Sábado, dia 29, às 17h',
      horarioEn: 'Saturday, the 29th, at 5 PM',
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
