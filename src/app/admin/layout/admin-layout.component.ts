import { Component, inject } from '@angular/core';
import { Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { AdminAuthService } from '../services/admin-auth.service';

@Component({
  selector: 'app-admin-layout',
  standalone: true,
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  templateUrl: './admin-layout.component.html',
  styleUrl: './admin-layout.component.scss'
})
export class AdminLayoutComponent {
  private auth = inject(AdminAuthService);
  private router = inject(Router);
  usuario = this.auth.getUsuario();

  sair(): void {
    const irParaLogin = () => this.router.navigate(['/admin/entrar']);
    this.auth.sair().subscribe({ complete: irParaLogin, error: irParaLogin });
  }
}
