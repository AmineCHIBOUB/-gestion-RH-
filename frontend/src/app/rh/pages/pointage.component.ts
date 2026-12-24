import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService, jourLocal } from '../../shared/ui';

interface Ligne { employe_id: number; employe: string; departement: string | null; statut: string | null; heure_entree: string | null; heure_sortie: string | null; pause: number; commentaire: string | null; }

/** Feuille de présence d'une journée, pour toute l'équipe. */
@Component({
  selector: 'app-pointage',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Pointage du jour</h1>
        <div class="header-actions">
          <input class="form-control" type="date" [(ngModel)]="jour" [max]="aujourdhui" (ngModelChange)="charger()" aria-label="Jour à pointer">
          <button class="btn" (click)="tousPresents()" [disabled]="!restants()">Marquer les {{ restants() }} restants présents</button>
        </div>
      </div>
      <form (ngSubmit)="enregistrer()">
        <div class="table-container">
          <table>
            <thead><tr><th>Employé</th><th>Statut</th><th>Arrivée</th><th>Départ</th><th>Pause (min)</th><th>Commentaire</th></tr></thead>
            <tbody>
              @for (l of lignes(); track l.employe_id; let i = $index) {
                <tr>
                  <td><strong>{{ l.employe }}</strong><br><small class="text-muted">{{ l.departement }}</small></td>
                  <td><select class="form-control" [name]="'s' + i" [(ngModel)]="l.statut" (ngModelChange)="maj()" [attr.aria-label]="'Statut de ' + l.employe">
                    <option [ngValue]="null">Non pointé</option>
                    @for (s of statuts; track s) { <option [ngValue]="s">{{ s | libelle }}</option> }
                  </select></td>
                  <td><input class="form-control" type="time" [name]="'e' + i" [(ngModel)]="l.heure_entree" [disabled]="!travaille(l)" [attr.aria-label]="'Arrivée de ' + l.employe"></td>
                  <td><input class="form-control" type="time" [name]="'d' + i" [(ngModel)]="l.heure_sortie" [disabled]="!travaille(l)" [attr.aria-label]="'Départ de ' + l.employe"></td>
                  <td><input class="form-control court" type="number" min="0" max="240" [name]="'p' + i" [(ngModel)]="l.pause" [disabled]="!travaille(l)" [attr.aria-label]="'Pause de ' + l.employe"></td>
                  <td><input class="form-control" maxlength="500" [name]="'c' + i" [(ngModel)]="l.commentaire" [attr.aria-label]="'Commentaire pour ' + l.employe"></td>
                </tr>
              }
            </tbody>
          </table>
          @if (!lignes().length) { <p class="no-data">Aucun employé actif à cette date.</p> }
        </div>
        <div class="form-actions"><button mat-flat-button color="primary" [disabled]="enCours() || !lignes().length">Enregistrer la journée</button></div>
      </form>
    </div>`,
  styles: `.court { width: 84px; } .form-control { min-width: 84px; } select { min-width: 130px !important; } .form-actions { margin-top: 16px; } .header-actions input { width: auto; }`
})
export class PointageComponent implements OnInit {
  private api = inject(ApiService);
  aujourdhui = jourLocal();
  jour = this.aujourdhui;
  statuts = ['present', 'retard', 'absent', 'conge'];
  lignes = signal<Ligne[]>([]);
  enCours = signal(false);
  restants = computed(() => this.lignes().filter(l => !l.statut).length);

  ngOnInit(): void { this.charger(); }

  async charger(): Promise<void> {
    if (this.jour) this.lignes.set(await this.api.get<Ligne[]>(`rh/presences/jour/${this.jour}`) ?? []);
  }

  travaille(l: Ligne): boolean { return l.statut === 'present' || l.statut === 'retard'; }

  maj(): void { this.lignes.update(l => [...l]); }

  tousPresents(): void {
    this.lignes.update(ls => ls.map(l => l.statut ? l : { ...l, statut: 'present', heure_entree: l.heure_entree || '09:00' }));
  }

  async enregistrer(): Promise<void> {
    const lignes = this.lignes().filter(l => l.statut).map(l => this.travaille(l)
      ? { ...l, heure_entree: l.heure_entree?.slice(0, 5) || null, heure_sortie: l.heure_sortie?.slice(0, 5) || null }
      : { ...l, heure_entree: null, heure_sortie: null, pause: 0 });
    if (!lignes.length) return this.api.info('Choisissez un statut pour au moins une personne.');
    this.enCours.set(true);
    const r = await this.api.put<Ligne[]>(`rh/presences/jour/${this.jour}`, { lignes });
    this.enCours.set(false);
    if (r) { this.lignes.set(r); this.api.info(`${lignes.length} présence(s) enregistrée(s).`); }
  }
}
