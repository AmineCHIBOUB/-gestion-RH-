import { Routes } from '@angular/router';

export const EMPLOYE_ROUTES: Routes = [
  { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
  { path: 'dashboard', loadComponent: () => import('./components/dashboard/employe-dashboard.component').then(m => m.EmployeDashboardComponent) },
  { path: 'profil', loadComponent: () => import('./pages/profil.component').then(m => m.ProfilComponent) },
  { path: 'conges', loadComponent: () => import('./components/conges/conges-list/conges-list.component').then(m => m.CongesListComponent) },
  { path: 'conges/nouvelle-demande', loadComponent: () => import('./pages/demande-conge.component').then(m => m.DemandeCongeComponent) },
  { path: 'bulletins', loadComponent: () => import('./pages/bulletins.component').then(m => m.BulletinsComponent) },
  { path: 'bulletins/:id', loadComponent: () => import('./pages/bulletin.component').then(m => m.BulletinComponent) },
  { path: 'temps', loadComponent: () => import('./pages/temps.component').then(m => m.TempsComponent) },
  { path: 'annonces', loadComponent: () => import('./pages/annonces.component').then(m => m.AnnoncesComponent) },
  { path: 'documents', loadComponent: () => import('./pages/documents.component').then(m => m.DocumentsComponent) }
];
