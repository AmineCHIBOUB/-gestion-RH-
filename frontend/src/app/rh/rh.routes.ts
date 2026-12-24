import { Route, Routes } from '@angular/router';

const rapport = (path: string, titre: string, nom = path): Route => ({
  path, data: { titre, rapport: `rh/rapports/${nom}` },
  loadComponent: () => import('../shared/rapport/rapport.component').then(m => m.RapportComponent)
});

export const RH_ROUTES: Routes = [
  { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
  { path: 'dashboard', loadComponent: () => import('./components/rh-dashboard/rh-dashboard.component').then(m => m.RhDashboardComponent) },

  { path: 'employes', loadComponent: () => import('./pages/employes.component').then(m => m.EmployesComponent) },
  { path: 'employes/nouveau', loadComponent: () => import('./pages/formulaire-employe.component').then(m => m.FormulaireEmployeComponent) },
  { path: 'employes/:id', loadComponent: () => import('./pages/fiche-employe.component').then(m => m.FicheEmployeComponent) },
  { path: 'employes/:id/modifier', loadComponent: () => import('./pages/formulaire-employe.component').then(m => m.FormulaireEmployeComponent) },

  { path: 'conges', loadComponent: () => import('./pages/conges.component').then(m => m.CongesComponent) },
  { path: 'conges/calendrier', loadComponent: () => import('./pages/calendrier-conges.component').then(m => m.CalendrierCongesComponent) },

  { path: 'pointage', loadComponent: () => import('./pages/pointage.component').then(m => m.PointageComponent) },
  { path: 'presences', redirectTo: 'presences/suivi', pathMatch: 'full' },
  { path: 'presences/suivi', loadComponent: () => import('./pages/presences.component').then(m => m.PresencesComponent) },
  { path: 'presences/feuilles-temps', loadComponent: () => import('./pages/feuilles-temps.component').then(m => m.FeuillesTempsComponent) },
  { path: 'presences/import', loadComponent: () => import('./pages/import-presences.component').then(m => m.ImportPresencesComponent) },

  { path: 'paie', loadComponent: () => import('./pages/paie.component').then(m => m.PaieComponent) },

  { path: 'recrutement', redirectTo: 'recrutement/offres', pathMatch: 'full' },
  { path: 'recrutement/offres', loadComponent: () => import('./pages/offres.component').then(m => m.OffresComponent) },
  { path: 'recrutement/candidatures', loadComponent: () => import('./pages/candidatures.component').then(m => m.CandidaturesComponent) },

  { path: 'annonces', loadComponent: () => import('./pages/annonces-rh.component').then(m => m.AnnoncesRhComponent) },
  { path: 'documents', loadComponent: () => import('./pages/documents-rh.component').then(m => m.DocumentsRhComponent) },

  { path: 'rapports', children: [
    { path: '', redirectTo: 'effectifs', pathMatch: 'full' },
    rapport('effectifs', 'Rapport des effectifs'), rapport('conges', 'Rapport des congés'), rapport('presences', 'Rapport des présences'),
    rapport('absences', 'Rapport des absences'), rapport('paie', 'Rapport de paie')
  ] }
];
