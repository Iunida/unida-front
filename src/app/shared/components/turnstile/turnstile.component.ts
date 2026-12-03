import { AfterViewInit, Component, ElementRef, EventEmitter, Input, NgZone, OnDestroy, Output, ViewChild, inject } from '@angular/core';

declare global {
  interface Window {
    turnstile?: {
      render(alvo: HTMLElement, opcoes: Record<string, unknown>): string;
      reset(id: string): void;
      remove(id: string): void;
    };
  }
}

let carregamentoDoScript: Promise<void> | null = null;

function carregarScript(): Promise<void> {
  carregamentoDoScript ??= new Promise<void>((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
    script.async = true;
    script.onload = () => resolve();
    script.onerror = () => {
      carregamentoDoScript = null;
      reject();
    };
    document.head.appendChild(script);
  });
  return carregamentoDoScript;
}

// Verificação anti-robô da Cloudflare (Turnstile). Só aparece quando a chave está configurada na API.
@Component({
  selector: 'app-turnstile',
  standalone: true,
  template: '<div #alvo class="turnstile"></div>',
  styles: ['.turnstile { display: flex; justify-content: center; min-height: 65px; margin: 16px 0 4px; }']
})
export class TurnstileComponent implements AfterViewInit, OnDestroy {
  @Input({ required: true }) siteKey!: string;
  @Input() idiomaEN = false;
  @Output() token = new EventEmitter<string | null>();
  @ViewChild('alvo') alvo!: ElementRef<HTMLDivElement>;

  private zone = inject(NgZone);
  private widgetId: string | null = null;

  ngAfterViewInit(): void {
    carregarScript()
      .then(() => {
        if (!window.turnstile) {
          return;
        }
        this.widgetId = window.turnstile.render(this.alvo.nativeElement, {
          sitekey: this.siteKey,
          language: this.idiomaEN ? 'en' : 'pt-br',
          callback: (token: string) => this.zone.run(() => this.token.emit(token)),
          'expired-callback': () => this.zone.run(() => this.token.emit(null)),
          'error-callback': () => this.zone.run(() => this.token.emit(null))
        });
      })
      .catch(() => this.token.emit(null));
  }

  // O token só vale uma vez: depois de um envio que deu erro, é preciso pedir outro.
  reiniciar(): void {
    if (this.widgetId && window.turnstile) {
      window.turnstile.reset(this.widgetId);
      this.token.emit(null);
    }
  }

  ngOnDestroy(): void {
    if (this.widgetId && window.turnstile) {
      window.turnstile.remove(this.widgetId);
    }
  }
}
