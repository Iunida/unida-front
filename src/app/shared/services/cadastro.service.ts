import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export type PrimeiraVez = 'primeira_vez' | 'ja_veio' | 'membro';

export interface NovoCadastro {
  nome: string;
  telefone: string;
  primeiraVez: PrimeiraVez;
  aniversarioDia: number | null;
  aniversarioMes: number | null;
  comoConheceu: string | null;
  comoConheceuTexto: string | null;
  querProgramacao: boolean;
  querDevocional: boolean;
  aceite: boolean;
  turnstileToken: string | null;
  site: string;
}

export interface ConfigPublica {
  turnstileSiteKey: string | null;
  canalWhatsapp: string | null;
}

// O que fica guardado no próprio celular depois do cadastro, para reconhecer a pessoa quando ela voltar.
export interface CadastroNoAparelho {
  nome: string;
  telefone: string;
  tipo: 'visitante' | 'membro';
  token: string;
}

@Injectable({
  providedIn: 'root'
})
export class CadastroService {
  private http = inject(HttpClient);
  private readonly chaveAparelho = 'unida-cadastro';

  getConfig(): Observable<ConfigPublica> {
    return this.http.get<ConfigPublica>('/api/config');
  }

  cadastrar(dados: NovoCadastro): Observable<{ token: string }> {
    return this.http.post<{ token: string }>('/api/cadastro', dados);
  }

  registrarVisita(telefone: string): Observable<unknown> {
    return this.http.post('/api/visita', { telefone });
  }

  descadastrar(telefone: string, turnstileToken: string | null): Observable<unknown> {
    return this.http.post('/api/descadastrar', { telefone, turnstileToken });
  }

  apagarMeusDados(token: string): Observable<unknown> {
    return this.http.post('/api/eu/apagar', {}, { headers: { 'X-Dispositivo': token } });
  }

  // localStorage pode estar bloqueado (aba anônima, navegador dentro de outro app), por isso o try/catch.
  getCadastroNoAparelho(): CadastroNoAparelho | null {
    try {
      const salvo = localStorage.getItem(this.chaveAparelho);
      return salvo ? JSON.parse(salvo) : null;
    } catch {
      return null;
    }
  }

  salvarCadastroNoAparelho(cadastro: CadastroNoAparelho): void {
    try {
      localStorage.setItem(this.chaveAparelho, JSON.stringify(cadastro));
    } catch {
      // Sem armazenamento a pessoa só não é reconhecida na próxima visita.
    }
  }

  esquecerCadastroNoAparelho(): void {
    try {
      localStorage.removeItem(this.chaveAparelho);
    } catch {
      // Nada a fazer.
    }
  }
}
