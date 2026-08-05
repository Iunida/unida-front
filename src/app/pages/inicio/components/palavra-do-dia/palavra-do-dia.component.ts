import { Component, Input, OnChanges, OnInit, SimpleChanges, inject } from '@angular/core';
import { VersiculoService, Versiculo } from '../../../../shared/services/versiculo.service';

@Component({
  selector: 'app-palavra-do-dia',
  standalone: true,
  imports: [],
  templateUrl: './palavra-do-dia.component.html',
  styleUrl: './palavra-do-dia.component.scss'
})
export class PalavraDoDiaComponent implements OnInit, OnChanges {
  @Input() idiomaEN: boolean = false;

  private versiculoService = inject(VersiculoService);
  versiculo: Versiculo | null = null;

  ngOnInit(): void {
    this.buscarVersiculo();
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['idiomaEN'] && !changes['idiomaEN'].firstChange) {
      this.buscarVersiculo();
    }
  }

  private buscarVersiculo(): void {
    this.versiculoService.getVersiculoDoDia(this.idiomaEN).subscribe(versiculo => {
      this.versiculo = versiculo;
    });
  }
}
