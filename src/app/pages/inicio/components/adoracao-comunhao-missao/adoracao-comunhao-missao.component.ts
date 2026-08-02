import { CommonModule } from '@angular/common';
import { Component, Input } from '@angular/core';
import { RouterLink } from '@angular/router';
import { SlickCarouselModule } from 'ngx-slick-carousel';

@Component({
  selector: 'app-adoracao-comunhao-missao',
  standalone: true,
  imports: [CommonModule, SlickCarouselModule, RouterLink],
  templateUrl: './adoracao-comunhao-missao.component.html',
  styleUrl: './adoracao-comunhao-missao.component.scss'
})
export class AdoracaoComunhaoMissaoComponent {
  @Input() idiomaEN: boolean = false;

  slides = [
    { img: "/assets/galeria/eder-quadriculado.jpg" },
    { img: "/assets/galeria/katia.jpg" },
    { img: "/assets/galeria/ze.jpg" },
    { img: "/assets/galeria/ster.jpg" },
    { img: "/assets/galeria/joao.jpg" },
    { img: "/assets/galeria/eder-quadriculado.jpg" },
    { img: "/assets/galeria/jhow.jpg" },
    { img: "/assets/galeria/junior-cantando.jpg" },
    { img: "/assets/galeria/linao-orando.jpg" },
    { img: "/assets/galeria/eder-quadriculado.jpg" },
    { img: "/assets/galeria/maise.jpg" },
    { img: "/assets/galeria/nessa.jpg" },
    { img: "/assets/galeria/robson.jpg" },
    { img: "/assets/galeria/eder-quadriculado.jpg" },
    { img: "/assets/galeria/ster.jpg" },
    { img: "/assets/galeria/sueli.jpg" },
  ];
  slideConfig = {
    "slidesToShow": 4,
    "slidesToScroll": 1,
    "autoplay": true,
    "autoplaySpeed": 2000,
    "pauseOnHover": true,
    "infinite": true,
    "responsive": [
      {
        "breakpoint": 992,
        "settings": {
          "arrows": true,
          "infinite": true,
          "slidesToShow": 1,
          "slidesToScroll": 1,
        }
      }
    ]
  };
}
