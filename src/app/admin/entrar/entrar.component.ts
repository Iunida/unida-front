import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ToastrService } from 'ngx-toastr';
import { mascararTelefone, telefoneValido } from '../../shared/utils/telefone';
import { AdminAuthService } from '../services/admin-auth.service';

@Component({
  selector: 'app-entrar',
  standalone: true,
  imports: [FormsModule, RouterLink],
  templateUrl: './entrar.component.html'
})
export class EntrarComponent implements OnInit {
  private auth = inject(AdminAuthService);
  private router = inject(Router);
  private toastService = inject(ToastrService);

  telefone = signal('');
  senha = signal('');
  mostrarSenha = signal(false);
  enviando = signal(false);
  primeiroAcessoDisponivel = signal(false);

  podeEntrar = computed(() => telefoneValido(this.telefone()) && this.senha().length >= 8);

  ngOnInit(): void {
    this.auth.primeiroAcessoDisponivel().subscribe(disponivel => this.primeiroAcessoDisponivel.set(disponivel));
  }

  digitarTelefone(evento: Event): void {
    const campo = evento.target as HTMLInputElement;
    campo.value = mascararTelefone(campo.value);
    this.telefone.set(campo.value);
  }

  entrar(): void {
    if (!this.podeEntrar() || this.enviando()) {
      return;
    }
    this.enviando.set(true);
    this.auth.entrar(this.telefone(), this.senha()).subscribe({
      next: () => this.router.navigate(['/admin/cadastros']),
      error: (erro: HttpErrorResponse) => {
        this.enviando.set(false);
        this.toastService.error(erro.error?.erro ?? 'Não foi possível entrar agora. Tente de novo.');
      }
    });
  }
}
