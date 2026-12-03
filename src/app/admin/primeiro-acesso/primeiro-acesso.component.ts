import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { Router, RouterLink } from '@angular/router';
import { ToastrService } from 'ngx-toastr';
import { mascararTelefone, telefoneValido } from '../../shared/utils/telefone';
import { AdminAuthService } from '../services/admin-auth.service';

// Cria o primeiro admin. Só funciona uma vez e exige a chave de instalação do config.php do servidor.
@Component({
  selector: 'app-primeiro-acesso',
  standalone: true,
  imports: [FormsModule, RouterLink],
  templateUrl: './primeiro-acesso.component.html'
})
export class PrimeiroAcessoComponent implements OnInit {
  private auth = inject(AdminAuthService);
  private router = inject(Router);
  private toastService = inject(ToastrService);

  disponivel = signal<boolean | null>(null);
  chave = signal('');
  nome = signal('');
  telefone = signal('');
  senha = signal('');
  confirmacao = signal('');
  enviando = signal(false);

  senhasDiferentes = computed(() => this.confirmacao() !== '' && this.senha() !== this.confirmacao());
  podeEnviar = computed(() =>
    this.chave() !== ''
    && this.nome().trim().length >= 2
    && telefoneValido(this.telefone())
    && this.senha().length >= 8
    && this.senha() === this.confirmacao()
  );

  ngOnInit(): void {
    this.auth.primeiroAcessoDisponivel().subscribe(disponivel => this.disponivel.set(disponivel));
  }

  digitarTelefone(evento: Event): void {
    const campo = evento.target as HTMLInputElement;
    campo.value = mascararTelefone(campo.value);
    this.telefone.set(campo.value);
  }

  enviar(): void {
    if (!this.podeEnviar() || this.enviando()) {
      return;
    }
    this.enviando.set(true);
    this.auth.primeiroAcesso({
      chave: this.chave(),
      nome: this.nome().trim(),
      telefone: this.telefone(),
      senha: this.senha()
    }).subscribe({
      next: () => {
        this.toastService.success('Admin criado! Agora entre com seu WhatsApp e senha.');
        this.router.navigate(['/admin/entrar']);
      },
      error: (erro: HttpErrorResponse) => {
        this.enviando.set(false);
        this.toastService.error(erro.error?.erro ?? 'Não foi possível concluir agora. Tente de novo.');
      }
    });
  }
}
