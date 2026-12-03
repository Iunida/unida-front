import { Component, ElementRef, HostListener, effect, inject, viewChild } from '@angular/core';
import { ConfirmacaoService } from '../../services/confirmacao.service';

/** Janela de confirmação única do site. Fica no app.component e responde ao ConfirmacaoService. */
@Component({
  selector: 'app-confirmacao',
  standalone: true,
  template: `
    @if (confirmacao.pedido(); as pedido) {
      <div class="modal-unida" (click)="confirmacao.responder(false)">
        <div class="modal-unida__caixa confirmacao" role="alertdialog" aria-modal="true"
          aria-labelledby="confirmacao-titulo" (click)="$event.stopPropagation()">
          <h2 id="confirmacao-titulo">{{ pedido.titulo }}</h2>
          @if (pedido.mensagem) {
            <p>{{ pedido.mensagem }}</p>
          }
          <div class="confirmacao__botoes">
            <button #cancelar type="button" class="unida-botao unida-botao--secundario unida-botao--compacto"
              (click)="confirmacao.responder(false)">
              {{ pedido.cancelar ?? 'Cancelar' }}
            </button>
            <button type="button" class="unida-botao unida-botao--compacto" [class.unida-botao--perigo]="pedido.perigo"
              (click)="confirmacao.responder(true)">
              {{ pedido.confirmar }}
            </button>
          </div>
        </div>
      </div>
    }
  `,
  styles: `
    .confirmacao {
      max-width: 440px;
      text-align: center;

      p {
        color: #555;
        margin-bottom: 0;
      }
    }

    .confirmacao__botoes {
      display: flex;
      justify-content: center;
      gap: 12px;
      margin-top: 24px;

      button {
        flex: 1;
      }
    }

    @media (max-width: 420px) {
      .confirmacao__botoes {
        flex-direction: column-reverse;
      }
    }
  `
})
export class ConfirmacaoComponent {
  confirmacao = inject(ConfirmacaoService);
  private botaoCancelar = viewChild<ElementRef<HTMLButtonElement>>('cancelar');

  constructor() {
    // Foco no "Cancelar": um Enter sem querer não apaga nada.
    effect(() => this.botaoCancelar()?.nativeElement.focus());
  }

  @HostListener('document:keydown.escape')
  fecharComEsc(): void {
    if (this.confirmacao.pedido()) {
      this.confirmacao.responder(false);
    }
  }
}
