import { CommonModule } from '@angular/common';
import { Component, Input, OnInit, inject } from '@angular/core';
import { Router, RouterLink } from '@angular/router';
import { SlickCarouselModule } from 'ngx-slick-carousel';
import { ProgramacaoService, ItemProgramacao } from '../../../../shared/services/programacao.service';

@Component({
  selector: 'app-principais-programacoes',
  standalone: true,
  imports: [CommonModule, SlickCarouselModule, RouterLink],
  templateUrl: './principais-programacoes.component.html',
  styleUrl: './principais-programacoes.component.scss'
})
export class PrincipaisProgramacoesComponent implements OnInit {
  @Input() idiomaEN: boolean = false;

  private programacaoService = inject(ProgramacaoService);
  private router = inject(Router);
  programacoes = this.programacaoService.getProgramacoes();
  proximoEvento = this.programacaoService.getProximoEvento();

  ngOnInit(): void {
    this.programacaoService.carregar();
  }

  slideConfig = {
    slidesToShow: 4,
    slidesToScroll: 1,
    autoplay: true,
    autoplaySpeed: 3500,
    pauseOnHover: true,
    infinite: true,
    arrows: true,
    dots: true,
    responsive: [
      { breakpoint: 992, settings: { slidesToShow: 3 } },
      { breakpoint: 768, settings: { slidesToShow: 2 } },
      { breakpoint: 500, settings: { slidesToShow: 1 } }
    ]
  };

  get mesAtual(): string {
    const mes = new Date().toLocaleDateString(this.idiomaEN ? 'en-US' : 'pt-BR', { month: 'long' });
    return mes.charAt(0).toUpperCase() + mes.slice(1);
  }

  get totalEventosLabel(): string {
    const n = this.programacoes().length;
    return this.idiomaEN
      ? `${n} event${n === 1 ? '' : 's'} this month`
      : `${n} evento${n === 1 ? '' : 's'} neste mês`;
  }

  abrirDetalhe(item: ItemProgramacao) {
    if (item.link) {
      this.router.navigate([item.link]);
    }
  }
}
