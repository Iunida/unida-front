import { Component, OnInit, inject } from '@angular/core';
import { VersiculoService, Versiculo } from '../../../../shared/services/versiculo.service';

@Component({
  selector: 'app-palavra-do-dia',
  standalone: true,
  imports: [],
  templateUrl: './palavra-do-dia.component.html',
  styleUrl: './palavra-do-dia.component.scss'
})
export class PalavraDoDiaComponent implements OnInit {
  private versiculoService = inject(VersiculoService);
  versiculo: Versiculo | null = null;

  ngOnInit(): void {
    this.versiculoService.getVersiculoDoDia().subscribe(versiculo => {
      this.versiculo = versiculo;
    });
  }
}
