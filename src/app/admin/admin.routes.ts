import { Routes } from '@angular/router';
import { adminGuard } from './admin.guard';

export const ADMIN_ROUTES: Routes = [
  {
    path: 'entrar',
    loadComponent: () => import('./entrar/entrar.component').then(m => m.EntrarComponent)
  },
  {
    path: 'primeiro-acesso',
    loadComponent: () => import('./primeiro-acesso/primeiro-acesso.component').then(m => m.PrimeiroAcessoComponent)
  },
  {
    path: 'criar-senha',
    loadComponent: () => import('./criar-senha/criar-senha.component').then(m => m.CriarSenhaComponent)
  },
  {
    path: '',
    canActivate: [adminGuard],
    loadComponent: () => import('./layout/admin-layout.component').then(m => m.AdminLayoutComponent),
    children: [
      { path: '', pathMatch: 'full', redirectTo: 'cadastros' },
      {
        path: 'cadastros',
        loadComponent: () => import('./cadastros/cadastros.component').then(m => m.CadastrosComponent)
      },
      {
        path: 'programacao',
        loadComponent: () => import('./programacao/programacao-admin.component').then(m => m.ProgramacaoAdminComponent)
      }
    ]
  }
];
