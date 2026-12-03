import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export interface EventoAdmin {
  id: number;
  data: string;
  hora: string;
  diaInteiro: boolean;
  tituloPt: string;
  tituloEn: string | null;
  icone: string;
  link: string | null;
  lembrarVespera: boolean;
  horarioPt: string;
  passado: boolean;
}

export interface DadosEvento {
  data: string;
  hora: string | null;
  diaInteiro: boolean;
  tituloPt: string;
  tituloEn: string;
  icone: string;
  link: string;
  lembrarVespera: boolean;
}

export interface ListaEventosAdmin {
  eventos: EventoAdmin[];
  destinatarios: number;
  precoMensagem: number;
}

@Injectable({
  providedIn: 'root'
})
export class AdminEventosService {
  private http = inject(HttpClient);

  getEventos(): Observable<ListaEventosAdmin> {
    return this.http.get<ListaEventosAdmin>('/api/admin/eventos');
  }

  criar(dados: DadosEvento): Observable<EventoAdmin> {
    return this.http.post<EventoAdmin>('/api/admin/eventos', dados);
  }

  atualizar(id: number, dados: DadosEvento): Observable<EventoAdmin> {
    return this.http.put<EventoAdmin>(`/api/admin/eventos/${id}`, dados);
  }

  remover(id: number): Observable<unknown> {
    return this.http.delete(`/api/admin/eventos/${id}`);
  }
}
