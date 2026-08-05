import { Component, HostListener, inject, OnInit } from '@angular/core';
import { DadosService } from '../../shared/services/dados.service';

@Component({
  selector: 'app-galeria',
  standalone: true,
  imports: [],
  templateUrl: './galeria.component.html',
  styleUrl: './galeria.component.scss'
})
export class GaleriaComponent implements OnInit {
  private dadosService = inject(DadosService);
  idiomaEN: any;

  // Troque por src/assets/ultimas-fotos assim que as fotos forem exportadas em JPEG/WebP.
  fotos: string[] = [
    'assets/galeria/edao.jpg',
    'assets/galeria/eder-quadriculado.jpg',
    'assets/galeria/jhow.jpg',
    'assets/galeria/joao.jpg',
    'assets/galeria/junior-cantando.jpg',
    'assets/galeria/katia.jpg',
    'assets/galeria/linao-orando.jpg',
    'assets/galeria/maise.jpg',
    'assets/galeria/nessa.jpg',
    'assets/galeria/robson.jpg',
    'assets/galeria/ster.jpg',
    'assets/galeria/sueli.jpg',
    'assets/galeria/jovens.png',
    'assets/galeria/louvor.png',
    'assets/galeria/ze.jpg',
    'assets/galeria/ministerio-crianca.jpg',
    'assets/galeria/semana-oracao.png',
    'assets/galeria/crianca.png',
    'assets/galeria/teens.png',
    'assets/galeria/domingo-culto.png',
    'assets/galeria/caio-isa.png',
    'assets/galeria/nino-ajuelhado.png',
    'assets/galeria/pam-caique.png',
    'assets/galeria/pastor-eder-mao-alto.jpg',
    'assets/galeria/pastor-eder-ok.jpg',
    'assets/galeria/pastor-eder-pregando.jpg',
    'assets/galeria/pastor-eder-valores.png',
  
    'assets/galeria/domingo.jpg'
    
  ];

  fotoSelecionada: string | null = null;

  ngOnInit(): void {
    this.idiomaEN = this.dadosService.getIdioma();
  }

  abrirFoto(src: string) {
    this.fotoSelecionada = src;
  }

  fecharFoto() {
    this.fotoSelecionada = null;
  }

  @HostListener('window:keydown.escape')
  onEscape() {
    this.fecharFoto();
  }
}
