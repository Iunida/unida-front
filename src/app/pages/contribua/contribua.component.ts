import { Component } from '@angular/core';
import copy from 'copy-to-clipboard';
import { ToastrService } from 'ngx-toastr';

@Component({
  selector: 'app-contribua',
  standalone: true,
  imports: [],
  templateUrl: './contribua.component.html',
  styleUrl: './contribua.component.scss'
})
export class ContribuaComponent {

  chavePix = "iunidavilacarrao@gmail.com";

  constructor(private toastService: ToastrService) { }

  copiarTexto() {
    copy(this.chavePix);
    this.toastService.success('Chave Pix copiada!');
  }
}
