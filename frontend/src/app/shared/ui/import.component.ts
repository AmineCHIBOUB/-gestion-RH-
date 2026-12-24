import { Component, inject, input, output, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { ApiService } from '../../core/services/api.service';

export interface ResultatImport { valides: number; erreurs: { ligne: number; message: string }[]; enregistre: boolean; comptes?: { nom: string; email: string; mot_de_passe: string }[]; }

/** Import CSV en deux temps : on vérifie le fichier, puis on enregistre. */
@Component({
  selector: 'app-import',
  imports: [MatButtonModule],
  template: `
    <div class="form-section">
      <div class="form-group"><label for="fichier">Fichier CSV</label><input id="fichier" type="file" accept=".csv,.txt" (change)="choisir($event)"></div>
      @if (resultat(); as r) {
        <p role="status"><strong>{{ r.valides }} {{ r.valides > 1 ? 'lignes correctes' : 'ligne correcte' }}</strong>{{ r.enregistre ? ' et enregistrées.' : ', rien n’est encore enregistré.' }}</p>
        @if (r.erreurs.length) {
          <p>{{ r.erreurs.length }} {{ r.erreurs.length > 1 ? 'lignes ignorées' : 'ligne ignorée' }} :</p>
          <ul>@for (e of r.erreurs.slice(0, 50); track e.ligne) { <li>Ligne {{ e.ligne }} : {{ e.message }}</li> }</ul>
        }
        @if (!r.enregistre && r.valides) { <button mat-flat-button color="primary" [disabled]="enCours()" (click)="lancer(false)">Enregistrer {{ r.valides }} {{ r.valides > 1 ? 'lignes' : 'ligne' }}</button> }
      }
    </div>`,
  styles: `.form-section { display: grid; gap: 16px; justify-items: start; } ul { margin: 0; padding-left: 20px; color: var(--rouge); }`
})
export class ImportComponent {
  private api = inject(ApiService);
  url = input.required<string>();
  termine = output<ResultatImport>();
  resultat = signal<ResultatImport | null>(null);
  enCours = signal(false);
  private fichier?: File;

  choisir(evenement: Event): void {
    this.fichier = (evenement.target as HTMLInputElement).files?.[0];
    this.resultat.set(null);
    if (this.fichier) this.lancer(true);
  }

  async lancer(essai: boolean): Promise<void> {
    this.enCours.set(true);
    const r = await this.api.envoyer<ResultatImport>(this.url(), { fichier: this.fichier, essai: essai ? 1 : 0 });
    this.enCours.set(false);
    if (r) { this.resultat.set(r); if (r.enregistre) this.termine.emit(r); }
  }
}
