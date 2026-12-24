import { Routes } from '@angular/router';
import { ShellComponent } from './shared/shell/shell.component';
import { AuthGuard } from './core/guards/auth.guard';
import { RoleGuard } from './core/guards/role.guard';
import { LoginComponent } from './auth/login/login.component';

export const routes: Routes = [
  {
    path: '',
    redirectTo: '/login',
    pathMatch: 'full'
  },
  {
    path: 'login',
    component: LoginComponent
  },
  {
    path: '',
    component: ShellComponent,
    canActivate: [AuthGuard],
    children: [
      { path: 'admin', canActivate: [RoleGuard], data: { roles: ['admin'] }, loadChildren: () => import('./admin/admin.routes').then(m => m.ADMIN_ROUTES) },
      { path: 'rh', canActivate: [RoleGuard], data: { roles: ['admin', 'rh'] }, loadChildren: () => import('./rh/rh.routes').then(m => m.RH_ROUTES) },
      { path: 'employe', loadChildren: () => import('./employe/employe.routes').then(m => m.EMPLOYE_ROUTES) },
      { path: 'compte/mot-de-passe', loadComponent: () => import('./shared/compte/mot-de-passe.component').then(m => m.MotDePasseComponent) }
    ]
  },
  {
    path: '**',
    redirectTo: '/login'
  }
];
