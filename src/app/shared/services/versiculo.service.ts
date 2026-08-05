import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, of } from 'rxjs';
import { map, tap, catchError } from 'rxjs/operators';

export interface Versiculo {
  livro: string;
  capitulo: number;
  numero: number;
  texto: string;
}

interface ReferenciaVersiculo {
  livro: string;
  codigo: string;
  capitulo: number;
  numero: number;
}

interface LivroApi {
  chapters: {
    chapter: number;
    verses: { number: number; text: string }[];
  }[];
}

// Nome em inglês de cada livro, pelo código OSIS (mesmo código usado nas referências).
const NOMES_EN: Record<string, string> = {
  John: 'John', Ps: 'Psalms', Phil: 'Philippians', Jer: 'Jeremiah', Rom: 'Romans',
  Prov: 'Proverbs', Isa: 'Isaiah', Matt: 'Matthew', '2Cor': '2 Corinthians', Josh: 'Joshua',
  Gal: 'Galatians', Eph: 'Ephesians', '1Cor': '1 Corinthians', Heb: 'Hebrews', Col: 'Colossians',
  '1Pet': '1 Peter', Deut: 'Deuteronomy', Eccl: 'Ecclesiastes', Lam: 'Lamentations', Mic: 'Micah',
  Zeph: 'Zephaniah', Mal: 'Malachi', Mark: 'Mark', Luke: 'Luke', Acts: 'Acts', '2Tim': '2 Timothy',
  '1Thess': '1 Thessalonians', '2Thess': '2 Thessalonians', Jas: 'James'
};

@Injectable({
  providedIn: 'root'
})
export class VersiculoService {
  private http = inject(HttpClient);

  // Dados da Bíblia hospedados no CDN do GitHub — muito mais estável que APIs de
  // terceiros em hospedagens gratuitas (a Bíblia Digital, por exemplo, estava fora
  // do ar quando implementamos isso). Português: Almeida Livre. Inglês: King James.
  private readonly baseUrlPt = 'https://raw.githubusercontent.com/midvash/bible-data/main/versions/pt/almeida-livre/books';
  private readonly baseUrlEn = 'https://raw.githubusercontent.com/midvash/bible-data/main/versions/en/kjv/books';
  private readonly chaveCache = 'unida-versiculo-do-dia';

  // Referências curadas (não sorteamos o livro inteiro pra não cair em genealogia).
  // Roda uma por dia do ano — 100 referências, repete só depois de ~100 dias.
  // Todas validadas contra os dados reais antes de entrar aqui.
  private readonly referencias: ReferenciaVersiculo[] = [
    { livro: 'João', codigo: 'John', capitulo: 3, numero: 16 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 23, numero: 1 },
    { livro: 'Filipenses', codigo: 'Phil', capitulo: 4, numero: 13 },
    { livro: 'Jeremias', codigo: 'Jer', capitulo: 29, numero: 11 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 8, numero: 28 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 3, numero: 5 },
    { livro: 'Isaías', codigo: 'Isa', capitulo: 41, numero: 10 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 11, numero: 28 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 46, numero: 1 },
    { livro: '2 Coríntios', codigo: '2Cor', capitulo: 5, numero: 17 },
    { livro: 'Josué', codigo: 'Josh', capitulo: 1, numero: 9 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 119, numero: 105 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 12, numero: 2 },
    { livro: 'Gálatas', codigo: 'Gal', capitulo: 5, numero: 22 },
    { livro: 'Efésios', codigo: 'Eph', capitulo: 2, numero: 8 },
    { livro: '1 Coríntios', codigo: '1Cor', capitulo: 13, numero: 4 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 27, numero: 1 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 16, numero: 3 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 6, numero: 33 },
    { livro: 'Hebreus', codigo: 'Heb', capitulo: 11, numero: 1 },
    { livro: 'Filipenses', codigo: 'Phil', capitulo: 4, numero: 6 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 37, numero: 4 },
    { livro: 'Isaías', codigo: 'Isa', capitulo: 40, numero: 31 },
    { livro: 'João', codigo: 'John', capitulo: 14, numero: 6 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 15, numero: 13 },
    { livro: '2 Timóteo', codigo: '2Tim', capitulo: 1, numero: 7 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 34, numero: 8 },
    { livro: 'Colossenses', codigo: 'Col', capitulo: 3, numero: 23 },
    { livro: '1 Pedro', codigo: '1Pet', capitulo: 5, numero: 7 },
    { livro: 'Deuteronômio', codigo: 'Deut', capitulo: 31, numero: 6 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 91, numero: 1 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 121, numero: 1 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 139, numero: 14 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 1, numero: 1 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 100, numero: 5 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 103, numero: 1 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 118, numero: 24 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 19, numero: 1 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 55, numero: 22 },
    { livro: 'Salmos', codigo: 'Ps', capitulo: 62, numero: 1 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 18, numero: 10 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 22, numero: 6 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 31, numero: 25 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 4, numero: 23 },
    { livro: 'Provérbios', codigo: 'Prov', capitulo: 15, numero: 1 },
    { livro: 'Eclesiastes', codigo: 'Eccl', capitulo: 3, numero: 1 },
    { livro: 'Isaías', codigo: 'Isa', capitulo: 26, numero: 3 },
    { livro: 'Isaías', codigo: 'Isa', capitulo: 43, numero: 2 },
    { livro: 'Isaías', codigo: 'Isa', capitulo: 55, numero: 8 },
    { livro: 'Isaías', codigo: 'Isa', capitulo: 9, numero: 6 },
    { livro: 'Jeremias', codigo: 'Jer', capitulo: 17, numero: 7 },
    { livro: 'Lamentações', codigo: 'Lam', capitulo: 3, numero: 22 },
    { livro: 'Miquéias', codigo: 'Mic', capitulo: 6, numero: 8 },
    { livro: 'Sofonias', codigo: 'Zeph', capitulo: 3, numero: 17 },
    { livro: 'Malaquias', codigo: 'Mal', capitulo: 3, numero: 10 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 5, numero: 16 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 6, numero: 34 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 7, numero: 7 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 19, numero: 26 },
    { livro: 'Mateus', codigo: 'Matt', capitulo: 28, numero: 20 },
    { livro: 'Marcos', codigo: 'Mark', capitulo: 11, numero: 24 },
    { livro: 'Marcos', codigo: 'Mark', capitulo: 10, numero: 27 },
    { livro: 'Lucas', codigo: 'Luke', capitulo: 1, numero: 37 },
    { livro: 'Lucas', codigo: 'Luke', capitulo: 6, numero: 38 },
    { livro: 'Lucas', codigo: 'Luke', capitulo: 11, numero: 9 },
    { livro: 'João', codigo: 'John', capitulo: 1, numero: 1 },
    { livro: 'João', codigo: 'John', capitulo: 8, numero: 32 },
    { livro: 'João', codigo: 'John', capitulo: 10, numero: 10 },
    { livro: 'João', codigo: 'John', capitulo: 13, numero: 34 },
    { livro: 'João', codigo: 'John', capitulo: 15, numero: 5 },
    { livro: 'João', codigo: 'John', capitulo: 16, numero: 33 },
    { livro: 'Atos', codigo: 'Acts', capitulo: 1, numero: 8 },
    { livro: 'Atos', codigo: 'Acts', capitulo: 16, numero: 31 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 5, numero: 8 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 6, numero: 23 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 10, numero: 9 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 12, numero: 12 },
    { livro: 'Romanos', codigo: 'Rom', capitulo: 12, numero: 21 },
    { livro: '1 Coríntios', codigo: '1Cor', capitulo: 10, numero: 13 },
    { livro: '1 Coríntios', codigo: '1Cor', capitulo: 16, numero: 14 },
    { livro: '2 Coríntios', codigo: '2Cor', capitulo: 4, numero: 16 },
    { livro: '2 Coríntios', codigo: '2Cor', capitulo: 9, numero: 7 },
    { livro: '2 Coríntios', codigo: '2Cor', capitulo: 12, numero: 9 },
    { livro: 'Gálatas', codigo: 'Gal', capitulo: 6, numero: 9 },
    { livro: 'Efésios', codigo: 'Eph', capitulo: 3, numero: 20 },
    { livro: 'Efésios', codigo: 'Eph', capitulo: 4, numero: 32 },
    { livro: 'Efésios', codigo: 'Eph', capitulo: 6, numero: 10 },
    { livro: 'Filipenses', codigo: 'Phil', capitulo: 1, numero: 6 },
    { livro: 'Filipenses', codigo: 'Phil', capitulo: 2, numero: 3 },
    { livro: 'Filipenses', codigo: 'Phil', capitulo: 4, numero: 4 },
    { livro: 'Filipenses', codigo: 'Phil', capitulo: 4, numero: 19 },
    { livro: 'Colossenses', codigo: 'Col', capitulo: 3, numero: 2 },
    { livro: 'Colossenses', codigo: 'Col', capitulo: 3, numero: 15 },
    { livro: '1 Tessalonicenses', codigo: '1Thess', capitulo: 5, numero: 16 },
    { livro: '1 Tessalonicenses', codigo: '1Thess', capitulo: 5, numero: 18 },
    { livro: '2 Tessalonicenses', codigo: '2Thess', capitulo: 3, numero: 3 },
    { livro: 'Tiago', codigo: 'Jas', capitulo: 1, numero: 2 },
    { livro: 'Tiago', codigo: 'Jas', capitulo: 1, numero: 5 },
    { livro: 'Tiago', codigo: 'Jas', capitulo: 4, numero: 7 },
    { livro: '1 Pedro', codigo: '1Pet', capitulo: 2, numero: 9 }
  ];

  getVersiculoDoDia(idiomaEN: boolean): Observable<Versiculo | null> {
    const hoje = this.getDataLocal();
    const chave = `${this.chaveCache}-${idiomaEN ? 'en' : 'pt'}`;
    const cacheBruto = localStorage.getItem(chave);

    if (cacheBruto) {
      const cache = JSON.parse(cacheBruto);
      if (cache.data === hoje) {
        return of(cache.versiculo);
      }
    }

    const referencia = this.referencias[this.getDiaDoAno() % this.referencias.length];
    const baseUrl = idiomaEN ? this.baseUrlEn : this.baseUrlPt;
    const nomeLivro = idiomaEN ? (NOMES_EN[referencia.codigo] ?? referencia.codigo) : referencia.livro;

    return this.http.get<LivroApi>(`${baseUrl}/${referencia.codigo}.json`).pipe(
      map(livro => {
        const capitulo = livro.chapters.find(c => c.chapter === referencia.capitulo);
        const verso = capitulo?.verses.find(v => v.number === referencia.numero);

        return {
          livro: nomeLivro,
          capitulo: referencia.capitulo,
          numero: referencia.numero,
          texto: verso?.text ?? ''
        };
      }),
      tap(versiculo => {
        localStorage.setItem(chave, JSON.stringify({ data: hoje, versiculo }));
      }),
      catchError(() => of(null))
    );
  }

  private getDiaDoAno(): number {
    const agora = new Date();
    const inicioDoAno = new Date(agora.getFullYear(), 0, 0);
    const diferenca = agora.getTime() - inicioDoAno.getTime();
    return Math.floor(diferenca / (1000 * 60 * 60 * 24));
  }

  // Data local do visitante (não UTC) — garante que a troca acontece à meia-noite
  // daqui, não 3h mais cedo por causa do fuso (toISOString() usa UTC).
  private getDataLocal(): string {
    const agora = new Date();
    const ano = agora.getFullYear();
    const mes = String(agora.getMonth() + 1).padStart(2, '0');
    const dia = String(agora.getDate()).padStart(2, '0');
    return `${ano}-${mes}-${dia}`;
  }
}
