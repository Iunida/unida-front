import { Component, inject, OnInit } from '@angular/core';
import { DadosService } from '../../shared/services/dados.service';
import { ProgramacaoService, ItemProgramacao } from '../../shared/services/programacao.service';

@Component({
  selector: 'app-programacoes',
  standalone: true,
  imports: [],
  templateUrl: './programacoes.component.html',
  styleUrl: './programacoes.component.scss'
})
export class ProgramacoesComponent implements OnInit {
  private dadosService = inject(DadosService);
  private programacaoService = inject(ProgramacaoService);
  idiomaEN: any;
  programacoes: ItemProgramacao[] = this.programacaoService.getProgramacoes();
  proximoEvento = this.programacaoService.getProximoEvento();

  ngOnInit(): void {
    this.idiomaEN = this.dadosService.getIdioma();
  }

  get mesAtual(): string {
    const mes = new Date().toLocaleDateString(this.idiomaEN() ? 'en-US' : 'pt-BR', { month: 'long' });
    return mes.charAt(0).toUpperCase() + mes.slice(1);
  }

  get totalEventosLabel(): string {
    const n = this.programacoes.length;
    return this.idiomaEN()
      ? `${n} event${n === 1 ? '' : 's'} this month`
      : `${n} evento${n === 1 ? '' : 's'} neste mês`;
  }
}
