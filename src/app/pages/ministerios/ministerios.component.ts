import { Component, inject, OnInit } from '@angular/core';
import { DadosService } from '../../shared/services/dados.service';

interface Ministerio {
  icone: string;
  tituloPt: string;
  tituloEn: string;
  descricaoPt?: string;
  descricaoEn?: string;
}

@Component({
  selector: 'app-ministerios',
  standalone: true,
  imports: [],
  templateUrl: './ministerios.component.html',
  styleUrl: './ministerios.component.scss'
})
export class MinisteriosComponent implements OnInit {
  private dadosService = inject(DadosService);
  idiomaEN: any;

  ministerios: Ministerio[] = [
    {
      icone: 'bi-person-badge-fill',
      tituloPt: 'Equipe Pastoral',
      tituloEn: 'Pastoral Team',
      descricaoPt: 'Pastores, Presbíteros e Evangelistas',
      descricaoEn: 'Pastors, Elders, and Evangelists'
    },
    {
      icone: 'bi-hand-thumbs-up-fill',
      tituloPt: 'Diaconia',
      tituloEn: 'Diaconate',
      descricaoPt: 'Acolhimento / Ação Social / Capelania',
      descricaoEn: 'Welcoming / Social Action / Chaplaincy'
    },
    {
      icone: 'bi-camera-reels-fill',
      tituloPt: 'Mídias',
      tituloEn: 'Media',
      descricaoPt: 'Fotografia, vídeo e transmissões',
      descricaoEn: 'Photography, video, and livestreams'
    },
    {
      icone: 'bi-music-note-beamed',
      tituloPt: 'Louvor',
      tituloEn: 'Praise',
      descricaoPt: 'Música e adoração',
      descricaoEn: 'Music and worship'
    },
    {
      icone: 'bi-emoji-smile-fill',
      tituloPt: 'Infantil',
      tituloEn: 'Kids',
      descricaoPt: 'Galera da Alegria',
      descricaoEn: 'Happiness Group'
    },
    {
      icone: 'bi-stars',
      tituloPt: 'Teens',
      tituloEn: 'Teens',
      descricaoPt: 'Ministério de adolescentes',
      descricaoEn: 'Teen ministry'
    },
    {
      icone: 'bi-fire',
      tituloPt: 'Jovens',
      tituloEn: 'Youth',
      descricaoPt: 'Comunhão e crescimento para jovens',
      descricaoEn: 'Fellowship and growth for young adults'
    },
    {
      icone: 'bi-sun-fill',
      tituloPt: 'Geração de Ouro',
      tituloEn: 'Golden Generation',
      descricaoPt: 'Ministério para a melhor idade',
      descricaoEn: 'Ministry for seniors'
    },
    {
      icone: 'bi-calendar2-event-fill',
      tituloPt: 'Eventos',
      tituloEn: 'Events',
      descricaoPt: 'Organização das programações especiais',
      descricaoEn: 'Planning of special programs'
    },
    {
      icone: 'bi-gender-female',
      tituloPt: 'Mulheres',
      tituloEn: 'Women',
      descricaoPt: 'Comunhão e discipulado para mulheres',
      descricaoEn: 'Fellowship and discipleship for women'
    },
    {
      icone: 'bi-gender-male',
      tituloPt: 'Homens',
      tituloEn: 'Men',
      descricaoPt: 'Comunhão e discipulado para homens',
      descricaoEn: 'Fellowship and discipleship for men'
    }
  ];

  ngOnInit(): void {
    this.idiomaEN = this.dadosService.getIdioma();
  }

  get totalMinisteriosLabel(): string {
    const n = this.ministerios.length;
    return this.idiomaEN()
      ? `${n} ministries`
      : `${n} ministérios`;
  }

  queroParticipar(ministerio: Ministerio) {
    const telefone = '5511945308006';
    const texto = `*Contato Via Site*%0A*Quero fazer parte do time: ${ministerio.tituloPt}*`;
    const url = `https://wa.me/${telefone}?text=${texto}`;
    window.open(url, '_blank');
  }
}
