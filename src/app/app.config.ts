import { ApplicationConfig } from '@angular/core';
import { provideRouter } from '@angular/router';
import { provideAnimations } from '@angular/platform-browser/animations'
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { routes } from './app.routes';
import { provideToastr } from 'ngx-toastr';
import { sessaoExpiradaInterceptor } from './admin/sessao-expirada.interceptor';

export const appConfig: ApplicationConfig = {
  providers: [
    provideRouter(routes),
    provideAnimations(),
    provideToastr(),
    // O HttpClient já manda o cookie XSRF-TOKEN de volta no cabeçalho X-XSRF-TOKEN (a API exige na área logada).
    provideHttpClient(withInterceptors([sessaoExpiradaInterceptor])),
  ]
};
