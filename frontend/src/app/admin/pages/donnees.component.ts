import { Component, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';
import { ImportComponent, ResultatImport } from '../../shared/ui/import.component';

@Component({
  selector: 'app-donnees',
  imports: [UI, ImportComponent],
  template: `
    <div>
      <div class="header"><h1>Données</h1></div>
      <h2>Exporter</h2>
      <div class="actions">@for (e of exports; track e.type) { <button class="btn" (click)="exporter(e.type)"><mat-icon>download</mat-icon>{{ e.titre }}</button> }</div>
      <h2>Importer des employés</h2>
      <p>Le fichier est d’abord vérifié : rien n’est enregistré sans votre accord. Les départements et les postes doivent déjà exister. <button class="lien" (click)="modele()">Télécharger le modèle</button></p>
      <app-import url="admin/donnees/import" (termine)="comptes.set($event.comptes ?? [])" />
      @if (comptes().length) {
        <div class="info-card" role="status"><h2>Mots de passe provisoires</h2><p>Ils ne seront plus affichés. Transmettez à chaque personne le sien.</p>
          <table><thead><tr><th>Employé</th><th>E-mail</th><th>Mot de passe</th></tr></thead><tbody>@for (c of comptes(); track c.email) { <tr><td>{{ c.nom }}</td><td>{{ c.email }}</td><td><code>{{ c.mot_de_passe }}</code></td></tr> }</tbody></table></div>
      }
    </div>`,
  styles: `.lien { padding: 0; border: 0; background: none; color: var(--petrole); font: inherit; text-decoration: underline; cursor: pointer; }`
})
export class DonneesComponent {
  private api = inject(ApiService);
  exports = [{ type: 'employes', titre: 'Employés' }, { type: 'conges', titre: 'Congés' }, { type: 'presences', titre: 'Présences' }, { type: 'bulletins', titre: 'Bulletins de paie' }];
  comptes = signal<NonNullable<ResultatImport['comptes']>>([]);
  exporter(type: string): void { this.api.telecharger(`admin/donnees/export/${type}`, `${type}.csv`); }
  modele(): void { this.api.telecharger('admin/donnees/modele', 'modele-employes.csv'); }
}
