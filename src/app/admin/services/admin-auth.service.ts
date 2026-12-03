import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, finalize, map, of, tap } from 'rxjs';

export interface UsuarioAdmin {
  id: number;
  nome: string;
}

export interface DadosPrimeiroAcesso {
  chave: string;
  nome: string;
  telefone: string;
  senha: string;
}

@Injectable({
  providedIn: 'root'
})
export class AdminAuthService {
  private http = inject(HttpClient);
  private usuario = signal<UsuarioAdmin | null>(null);

  getUsuario() {
    return this.usuario.asReadonly();
  }

  // A sessão mora num cookie HttpOnly; quem confirma se ela vale é sempre a API.
  verificarSessao(): Observable<boolean> {
    return this.http.get<UsuarioAdmin>('/api/admin/eu').pipe(
      tap(usuario => this.usuario.set(usuario)),
      map(() => true),
      catchError(() => {
        this.usuario.set(null);
        return of(false);
      })
    );
  }

  entrar(telefone: string, senha: string): Observable<UsuarioAdmin> {
    return this.http.post<UsuarioAdmin>('/api/admin/entrar', { telefone, senha }).pipe(
      tap(usuario => this.usuario.set(usuario))
    );
  }

  sair(): Observable<unknown> {
    return this.http.post('/api/admin/sair', {}).pipe(finalize(() => this.usuario.set(null)));
  }

  primeiroAcessoDisponivel(): Observable<boolean> {
    return this.http.get<{ disponivel: boolean }>('/api/admin/primeiro-acesso').pipe(
      map(resposta => resposta.disponivel),
      catchError(() => of(false))
    );
  }

  primeiroAcesso(dados: DadosPrimeiroAcesso): Observable<unknown> {
    return this.http.post('/api/admin/primeiro-acesso', dados);
  }

  criarSenha(token: string, senha: string): Observable<unknown> {
    return this.http.post('/api/admin/criar-senha', { token, senha });
  }
}
