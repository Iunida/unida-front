import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export interface PessoaAdmin {
  id: number;
  nome: string;
  telefone: string;
  whatsapp: string;
  tipo: 'visitante' | 'membro';
  primeiraResposta: 'primeira_vez' | 'ja_veio' | 'membro';
  visitas: number;
  primeiraVisita: string | null;
  ultimaVisita: string | null;
  aniversario: string | null;
  comoConheceu: string | null;
  comoConheceuTexto: string | null;
  querDevocional: boolean;
  querProgramacao: boolean;
  descadastrado: boolean;
  isAdmin: boolean;
  cadastradoEm: string;
}

@Injectable({
  providedIn: 'root'
})
export class AdminPessoasService {
  private http = inject(HttpClient);

  getPessoas(): Observable<PessoaAdmin[]> {
    return this.http.get<PessoaAdmin[]>('/api/admin/pessoas');
  }

  alterarTipo(id: number, tipo: PessoaAdmin['tipo']): Observable<unknown> {
    return this.http.patch(`/api/admin/pessoas/${id}`, { tipo });
  }

  registrarVisita(id: number): Observable<unknown> {
    return this.http.post(`/api/admin/pessoas/${id}/visitas`, {});
  }

  definirAdmin(id: number, admin: boolean): Observable<{ link: string | null }> {
    return this.http.put<{ link: string | null }>(`/api/admin/pessoas/${id}/admin`, { admin });
  }

  novoLinkSenha(id: number): Observable<{ link: string }> {
    return this.http.post<{ link: string }>(`/api/admin/pessoas/${id}/link-senha`, {});
  }

  remover(id: number): Observable<unknown> {
    return this.http.delete(`/api/admin/pessoas/${id}`);
  }

  exportarContatos(ids: number[]): Observable<Blob> {
    return this.http.post('/api/admin/pessoas/contatos', { ids }, { responseType: 'blob' });
  }
}
