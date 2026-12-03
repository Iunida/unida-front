import { Injectable, signal } from '@angular/core';

export interface PedidoConfirmacao {
  titulo: string;
  mensagem?: string;
  confirmar: string;
  cancelar?: string;
  // Botão vermelho, para ações que apagam ou tiram algo.
  perigo?: boolean;
}

interface PedidoAberto extends PedidoConfirmacao {
  responder: (confirmado: boolean) => void;
}

/** Substitui o confirm() do navegador, que alguns navegadores bloqueiam, por uma janela do próprio site. */
@Injectable({ providedIn: 'root' })
export class ConfirmacaoService {
  readonly pedido = signal<PedidoAberto | null>(null);

  perguntar(pedido: PedidoConfirmacao): Promise<boolean> {
    this.pedido()?.responder(false);
    return new Promise(resolve => this.pedido.set({ ...pedido, responder: resolve }));
  }

  responder(confirmado: boolean): void {
    const aberto = this.pedido();
    this.pedido.set(null);
    aberto?.responder(confirmado);
  }
}
