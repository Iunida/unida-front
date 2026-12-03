import { HttpErrorResponse, HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { catchError, throwError } from 'rxjs';

// Se a sessão da área logada cair no meio do uso (tempo esgotado, acesso removido), volta para o login.
export const sessaoExpiradaInterceptor: HttpInterceptorFn = (req, next) => {
  const router = inject(Router);
  return next(req).pipe(
    catchError((erro: HttpErrorResponse) => {
      const rotaProtegida = req.url.startsWith('/api/admin/')
        && !req.url.endsWith('/eu')
        && !req.url.endsWith('/entrar');
      if (erro.status === 401 && rotaProtegida) {
        router.navigate(['/admin/entrar']);
      }
      return throwError(() => erro);
    })
  );
};
