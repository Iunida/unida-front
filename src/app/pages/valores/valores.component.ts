import { Component, inject, OnInit } from '@angular/core';
import { RouterLink } from '@angular/router';
import { DadosService } from '../../shared/services/dados.service';

@Component({
  selector: 'app-valores',
  standalone: true,
  imports: [
    RouterLink
  ],
  templateUrl: './valores.component.html',
  styleUrl: './valores.component.scss'
})
export class ValoresComponent implements OnInit {

private dadosService = inject(DadosService);
idiomaEN: any;

  ngOnInit(): void {
    this.idiomaEN = this.dadosService.getIdioma();
  }
}

