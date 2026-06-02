import { Component, inject, OnInit } from '@angular/core';
import { DadosService } from '../../shared/services/dados.service';
import { PrincipaisProgramacoesComponent } from '../inicio/components/principais-programacoes/principais-programacoes.component';

@Component({
  selector: 'app-programacoes',
  standalone: true,
  imports: [PrincipaisProgramacoesComponent],
  templateUrl: './programacoes.component.html',
  styleUrl: './programacoes.component.scss'
})
export class ProgramacoesComponent implements OnInit {
  private dadosService = inject(DadosService);
  idiomaEN: any;

  ngOnInit(): void {
    this.idiomaEN = this.dadosService.getIdioma();
  }
}
