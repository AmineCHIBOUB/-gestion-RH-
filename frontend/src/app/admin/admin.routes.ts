import { Route, Routes } from '@angular/router';

const rapport = (path: string, titre: string): Route => ({
  path, data: { titre, rapport: `admin/rapports/${path}` },
  loadComponent: () => import('../shared/rapport/rapport.component').then(m => m.RapportComponent)
});

export const ADMIN_ROUTES: Routes = [
  { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
  { path: 'dashboard', loadComponent: () => import('./components/dashboard/admin-dashboard.component').then(m => m.AdminDashboardComponent) },
  { path: 'users', loadComponent: () => import('./pages/utilisateurs.component').then(m => m.UtilisateursComponent) },
  { path: 'roles', loadComponent: () => import('./pages/roles.component').then(m => m.RolesComponent) },
  { path: 'departments', loadComponent: () => import('./components/departments/department-list.component').then(m => m.DepartmentListComponent) },
  { path: 'posts', loadComponent: () => import('./components/departments/post-management/post-management.component').then(m => m.PostManagementComponent) },
  { path: 'rapports', children: [
    { path: '', redirectTo: 'utilisateurs', pathMatch: 'full' },
    rapport('utilisateurs', 'Rapport des utilisateurs'), rapport('activite', 'Rapport d’activité'), rapport('finances', 'Rapport financier')
  ] },
  { path: 'logs', redirectTo: 'logs/audit', pathMatch: 'full' },
  { path: 'logs/audit', loadComponent: () => import('./components/logs/audit-logs/audit-logs.component').then(m => m.AuditLogsComponent) },
  { path: 'logs/system', loadComponent: () => import('./components/logs/system-logs/system-logs.component').then(m => m.SystemLogsComponent) },
  { path: 'donnees', loadComponent: () => import('./pages/donnees.component').then(m => m.DonneesComponent) },
  { path: 'parametres', loadComponent: () => import('./pages/parametres.component').then(m => m.ParametresComponent) }
];
