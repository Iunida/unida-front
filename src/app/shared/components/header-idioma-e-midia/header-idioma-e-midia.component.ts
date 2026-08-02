import { Component, HostListener, inject, OnInit } from '@angular/core';
import { DadosService } from '../../services/dados.service';

@Component({
  selector: 'app-header-idioma-e-midia',
  standalone: true,
  imports: [],
  templateUrl: './header-idioma-e-midia.component.html',
  styleUrl: './header-idioma-e-midia.component.scss'
})
export class HeaderIdiomaEMidiaComponent implements OnInit {
  private dadosService = inject(DadosService);

  idiomaEN: any;
  scrolled = false;

  ngOnInit(): void {
    // Cobre o caso de a página já carregar com scroll (ex: navegação por âncora).
    this.atualizarScroll();
  }

  @HostListener('window:scroll')
  @HostListener('document:touchmove')
  onWindowScroll() {
    this.atualizarScroll();
  }

  private atualizarScroll() {
    const posicao = window.scrollY || document.documentElement.scrollTop || document.body.scrollTop || 0;
    this.scrolled = posicao > 80;
  }

  setIdioma(valor: boolean) {
    this.dadosService.setIdioma(valor);
    this.idiomaEN = valor;
  }
}
