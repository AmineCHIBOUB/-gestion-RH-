import { Component } from '@angular/core';
import { ImportComponent } from '../../shared/ui/import.component';

@Component({
  selector: 'app-import-presences',
  imports: [ImportComponent],
  template: `
    <div>
      <div class="header"><h1>Importer des présences</h1></div>
      <div class="info-card">
        <p>Le fichier contient les colonnes <code>email;date;entree;sortie</code>. Vous pouvez ajouter <code>pause</code> (minutes), <code>statut</code> et <code>commentaire</code>.</p>
        <p>Exemple : <code>camille@entreprise.fr;24/12/2026;09:00;17:30</code></p>
        <p>Si un employé est déjà pointé ce jour-là, la ligne du fichier remplace l’ancienne.</p>
      </div>
      <app-import url="rh/presences/import" />
    </div>`,
  styles: `.info-card { display: grid; gap: 8px; } code { padding: 2px 6px; border-radius: 4px; background: var(--brume); }`
})
export class ImportPresencesComponent {}
