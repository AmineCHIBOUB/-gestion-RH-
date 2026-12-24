import { Pipe, PipeTransform } from '@angular/core';

const LIBELLES: Record<string, string> = {
  // présences
  present: 'Présent', retard: 'En retard', absent: 'Absent', conge: 'En congé',
  // feuilles de temps
  nouvelle: 'À remplir', brouillon: 'Brouillon', soumise: 'Envoyée', validee: 'Validée', rejetee: 'À corriger',
  // annonces et offres
  publiee: 'Publiée', archivee: 'Archivée', fermee: 'Fermée', pourvue: 'Pourvue',
  generale: 'Général', rh: 'RH', technique: 'Technique', securite: 'Sécurité', evenement: 'Événement', urgente: 'Urgent',
  basse: 'Basse', normale: 'Normale', haute: 'Haute',
  // documents
  contrat: 'Contrat', reglement: 'Règlement', formation: 'Formation', formulaire: 'Formulaire', note: 'Note', autre: 'Autre',
  // paie
  valide: 'Validé', envoye: 'Envoyé', archive: 'Archivé', prime: 'Prime', bonus: 'Bonus', deduction: 'Déduction', remboursement: 'Remboursement',
  // employés
  actif: 'Actif', inactif: 'Inactif', suspendu: 'Suspendu',
};

@Pipe({ name: 'libelle' })
export class LibellePipe implements PipeTransform {
  transform(valeur: string | null | undefined): string {
    return valeur ? LIBELLES[valeur] ?? valeur : '';
  }
}

/** Date du jour dans le fuseau du navigateur, au format AAAA-MM-JJ. */
export function jourLocal(date = new Date()): string {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

export const TYPES_FICHIERS = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.txt,.csv';
