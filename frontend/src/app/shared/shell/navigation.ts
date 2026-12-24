export interface Lien { titre: string; route: string; }
export interface Groupe { titre: string; icone: string; route?: string; liens?: Lien[]; }

const lien = (titre: string, route: string): Lien => ({ titre, route });

const RH: Groupe[] = [
  { titre: 'Tableau de bord', icone: 'space_dashboard', route: '/rh/dashboard' },
  { titre: 'Employés', icone: 'group', route: '/rh/employes' },
  { titre: 'Pointage du jour', icone: 'how_to_reg', route: '/rh/pointage' },
  { titre: 'Congés', icone: 'beach_access', liens: [
    lien('À valider', '/rh/conges/validation'), lien('Demandes', '/rh/conges/demandes'),
    lien('Calendrier', '/rh/conges/calendrier'), lien('Historique', '/rh/conges/historique')] },
  { titre: 'Présences', icone: 'schedule', liens: [
    lien('Suivi', '/rh/presences/suivi'), lien('Feuilles de temps', '/rh/presences/feuilles-temps'),
    lien('Ajustements', '/rh/presences/ajustements'), lien('Import', '/rh/presences/import'),
    lien('Rapports', '/rh/presences/rapports')] },
  { titre: 'Paie', icone: 'payments', liens: [
    lien('Générer les bulletins', '/rh/gestion-paie/calcul-paie'), lien('Bulletins', '/rh/paie/bulletins'),
    lien('Préparation', '/rh/paie/preparation'), lien('Éléments variables', '/rh/paie/elements-variables'),
    lien('Export', '/rh/paie/export')] },
  { titre: 'Recrutement', icone: 'person_search', liens: [
    lien('Offres d’emploi', '/rh/recrutement/offres'), lien('Candidatures', '/rh/recrutement/candidatures'),
    lien('Suivi des candidats', '/rh/recrutement/suivi-candidats')] },
  { titre: 'Rapports', icone: 'bar_chart', liens: [
    lien('Effectifs', '/rh/rapports/effectifs'), lien('Congés', '/rh/rapports/conges'),
    lien('Absences', '/rh/rapports/absences'), lien('Paie', '/rh/rapports/paie')] },
];

const ADMIN: Groupe[] = [
  { titre: 'Tableau de bord', icone: 'space_dashboard', route: '/admin/dashboard' },
  { titre: 'Utilisateurs', icone: 'group', route: '/admin/users' },
  { titre: 'Rôles', icone: 'admin_panel_settings', route: '/admin/roles' },
  { titre: 'Départements', icone: 'domain', route: '/admin/departments' },
  { titre: 'Postes', icone: 'work_outline', route: '/admin/posts' },
  { titre: 'Rapports', icone: 'bar_chart', liens: [
    lien('Utilisateurs', '/admin/reports/users'), lien('Activité', '/admin/reports/activities'),
    lien('Finances', '/admin/reports/financial')] },
  { titre: 'Journaux', icone: 'receipt_long', liens: [
    lien('Actions', '/admin/logs/audit'), lien('Système', '/admin/logs/system')] },
  { titre: 'Données', icone: 'import_export', liens: [
    lien('Import', '/admin/data/import'), lien('Export', '/admin/data/export')] },
  { titre: 'Paramètres', icone: 'tune', liens: [
    lien('Généraux', '/admin/settings/general'), lien('Paie', '/admin/settings/payroll'),
    lien('Documents', '/admin/settings/documents')] },
];

const EMPLOYE: Groupe[] = [
  { titre: 'Accueil', icone: 'space_dashboard', route: '/employe/dashboard' },
  { titre: 'Mes congés', icone: 'beach_access', route: '/employe/conges' },
  { titre: 'Mes feuilles de temps', icone: 'schedule', route: '/employe/temps' },
  { titre: 'Mes bulletins de paie', icone: 'payments', route: '/employe/bulletins' },
  { titre: 'Mes documents', icone: 'folder_open', route: '/employe/documents' },
  { titre: 'Annonces', icone: 'campaign', route: '/employe/annonces' },
  { titre: 'Mon profil', icone: 'person_outline', route: '/employe/profil' },
];

export const ESPACES: Record<string, { nom: string; menu: Groupe[] }> = {
  admin: { nom: 'Administration', menu: ADMIN },
  rh: { nom: 'Ressources humaines', menu: RH },
  employe: { nom: 'Espace employé', menu: EMPLOYE },
};
