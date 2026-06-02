import { Component, Input } from '@angular/core';
import { ToastrService } from 'ngx-toastr';

@Component({
  selector: 'app-contato-campos',
  standalone: true,
  imports: [],
  templateUrl: './contato-campos.component.html',
  styleUrl: './contato-campos.component.scss'
})
export class ContatoCamposComponent {
  @Input() idiomaEN: boolean = false;

  constructor(
    private toastService: ToastrService
  ) { }

  enviar(nome: string, email: string, mensagem: string) {
    this.toastService.success("Mensagem enviada com sucesso!");
    const telefone = '5511945308006';

    // Monta o texto da mensagem
    const texto = `*Novo Contato Via Site*%0A%0A` +
      `*Nome:* ${nome}%0A` +
      `*E-mail:* ${email}%0A` +
      `*Mensagem:* ${mensagem}`;

    // Cria a URL do WhatsApp
    const url = `https://wa.me/${telefone}?text=${texto}`;

    // Abre em uma nova aba
    window.open(url, '_blank');
  }
}
