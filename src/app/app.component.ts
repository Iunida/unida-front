import { Component, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { NavigationEnd, Router, RouterOutlet } from '@angular/router';
import { filter, map } from 'rxjs';
import { ConfirmacaoComponent } from './shared/components/confirmacao/confirmacao.component';
import { FooterComponent } from './shared/components/footer/footer.component';
import { HeaderIdiomaEMidiaComponent } from './shared/components/header-idioma-e-midia/header-idioma-e-midia.component';
import { HeaderComponent } from './shared/components/header/header.component';

@Component({
  selector: 'app-root',
  standalone: true,
  imports:
  [
    RouterOutlet,
    HeaderComponent,
    HeaderIdiomaEMidiaComponent,
    FooterComponent,
    ConfirmacaoComponent
  ],
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss'
})
export class AppComponent {
  private router = inject(Router);

  // A área logada tem o próprio topo; o cabeçalho e o rodapé do site ficam de fora.
  areaAdmin = toSignal(
    this.router.events.pipe(
      filter((evento): evento is NavigationEnd => evento instanceof NavigationEnd),
      map(evento => evento.urlAfterRedirects.startsWith('/admin'))
    ),
    { initialValue: location.pathname.startsWith('/admin') }
  );

  onActivate(): void {
    console.log('passou')
    document.documentElement.scrollTop = 0;
    document.body.scrollTop = 0;
  }
}
