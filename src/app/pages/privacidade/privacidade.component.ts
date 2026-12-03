import { Component, inject } from '@angular/core';
import { RouterLink } from '@angular/router';
import { DadosService } from '../../shared/services/dados.service';

@Component({
  selector: 'app-privacidade',
  standalone: true,
  imports: [RouterLink],
  templateUrl: './privacidade.component.html',
  styleUrl: './privacidade.component.scss'
})
export class PrivacidadeComponent {
  private dadosService = inject(DadosService);
  idiomaEN = this.dadosService.getIdioma();
}
