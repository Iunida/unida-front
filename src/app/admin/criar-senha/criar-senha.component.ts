import { HttpErrorResponse } from '@angular/common/http';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { ToastrService } from 'ngx-toastr';
import { AdminAuthService } from '../services/admin-auth.service';

// Tela aberta pelo link que o admin novo recebe. O token vem depois do "#" (não vai para log de servidor).
@Component({
  selector: 'app-criar-senha',
  standalone: true,
  imports: [FormsModule, RouterLink],
  templateUrl: './criar-senha.component.html'
})
export class CriarSenhaComponent implements OnInit {
  private auth = inject(AdminAuthService);
  private route = inject(ActivatedRoute);
  private toastService = inject(ToastrService);

  token = '';
  senha = signal('');
  confirmacao = signal('');
  enviando = signal(false);
  concluido = signal(false);

  senhasDiferentes = computed(() => this.confirmacao() !== '' && this.senha() !== this.confirmacao());
  podeEnviar = computed(() => this.senha().length >= 8 && this.senha() === this.confirmacao());

  ngOnInit(): void {
    this.token = this.route.snapshot.fragment ?? '';
    // Tira o token da barra de endereço para ele não ficar no histórico do navegador.
    history.replaceState(history.state, '', location.pathname);
  }

  enviar(): void {
    if (!this.podeEnviar() || this.enviando()) {
      return;
    }
    this.enviando.set(true);
    this.auth.criarSenha(this.token, this.senha()).subscribe({
      next: () => {
        this.enviando.set(false);
        this.concluido.set(true);
      },
      error: (erro: HttpErrorResponse) => {
        this.enviando.set(false);
        this.toastService.error(erro.error?.erro ?? 'Não foi possível salvar agora. Tente de novo.');
      }
    });
  }
}
