import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService, jourLocal } from '../../shared/ui';

interface Resume { id: number | null; semaine: number; annee: number; statut: string; debut: string; fin: string; total: number; supplementaires: number; }
interface Feuille extends Resume { commentaire: string | null; jours: { date: string; heures: number; tache: string }[]; }

/** Une semaine à remplir, et l'historique en dessous. */
@Component({
  selector: 'app-temps',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Mes feuilles de temps</h1></div>
      @if (feuille(); as f) {
        <form class="form-section" (ngSubmit)="enregistrer(true)">
          <div class="semaine">
            <button type="button" class="btn btn-sm" (click)="decaler(-7)" aria-label="Semaine précédente"><mat-icon>chevron_left</mat-icon></button>
            <h2>Semaine {{ f.semaine }}, du {{ f.debut | date:'d MMMM' }} au {{ f.fin | date:'d MMMM y' }}</h2>
            <button type="button" class="btn btn-sm" (click)="decaler(7)" aria-label="Semaine suivante"><mat-icon>chevron_right</mat-icon></button>
            <span class="status-badge statut-{{ f.statut }}">{{ f.statut | libelle }}</span>
          </div>
          @for (j of f.jours; track j.date; let i = $index) {
            <div class="jour">
              <label [for]="'h' + i">{{ j.date | date:'EEEE d' }}</label>
              <input class="form-control" [id]="'h' + i" type="number" min="0" max="14" step="0.25" [name]="'h' + i" [(ngModel)]="j.heures" (ngModelChange)="recalculer()" [disabled]="verrouillee()">
              <input class="form-control" type="text" maxlength="255" [name]="'t' + i" [(ngModel)]="j.tache" [disabled]="verrouillee()" placeholder="Travail effectué" [attr.aria-label]="'Travail effectué ' + (j.date | date:'EEEE')">
            </div>
          }
          <div class="form-group"><label for="commentaire">Commentaire pour les RH</label><textarea id="commentaire" name="commentaire" rows="2" maxlength="1000" [(ngModel)]="f.commentaire" [disabled]="verrouillee()"></textarea></div>
          <div class="form-actions">
            <strong class="total">{{ total() | number }} h</strong>
            @if (!verrouillee()) {
              <button type="button" class="btn" (click)="enregistrer(false)" [disabled]="enCours()">Enregistrer le brouillon</button>
              <button mat-flat-button color="primary" [disabled]="enCours() || total() <= 0">Envoyer aux RH</button>
            }
          </div>
        </form>
      }
      <h2>Mes dernières semaines</h2>
      <div class="table-container">
        <table>
          <thead><tr><th>Semaine</th><th class="nombre">Heures</th><th class="nombre">Dont supplémentaires</th><th>Statut</th><th></th></tr></thead>
          <tbody>
            @for (r of historique(); track r.id) {
              <tr><td>{{ r.debut | date:'d MMM' }} au {{ r.fin | date:'d MMM y' }}</td><td class="nombre">{{ r.total | number }}</td><td class="nombre">{{ r.supplementaires | number }}</td>
                <td><span class="status-badge statut-{{ r.statut }}">{{ r.statut | libelle }}</span></td>
                <td class="fin"><button class="btn btn-sm" (click)="ouvrir(r.debut)">Ouvrir</button></td></tr>
            }
          </tbody>
        </table>
        @if (!historique().length) { <p class="no-data">Vos semaines enregistrées apparaîtront ici.</p> }
      </div>
    </div>`,
  styles: `
    .semaine { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }
    .jour { display: grid; grid-template-columns: 130px 100px 1fr; align-items: center; gap: 12px; padding: 6px 0; }
    .jour label { text-transform: capitalize; } .total { margin-right: auto; font: 700 1.5rem var(--titres); }
    .form-group { margin: 12px 0 16px; }
    @media (max-width: 600px) { .jour { grid-template-columns: 1fr 100px; } .jour input[type=text] { grid-column: 1 / -1; } }`
})
export class TempsComponent implements OnInit {
  private api = inject(ApiService);
  feuille = signal<Feuille | null>(null);
  historique = signal<Resume[]>([]);
  total = signal(0);
  enCours = signal(false);
  verrouillee = computed(() => ['soumise', 'validee'].includes(this.feuille()?.statut ?? ''));

  ngOnInit(): void {
    this.ouvrir(jourLocal());
    this.chargerHistorique();
  }

  async ouvrir(jour: string): Promise<void> {
    const f = await this.api.get<Feuille>(`feuilles-temps/semaine/${jour}`);
    if (f) this.afficher(f);
  }

  decaler(jours: number): void {
    const d = new Date(this.feuille()!.debut + 'T12:00');
    d.setDate(d.getDate() + jours);
    this.ouvrir(jourLocal(d));
  }

  recalculer(): void {
    this.total.set((this.feuille()?.jours ?? []).reduce((s, j) => s + (Number(j.heures) || 0), 0));
  }

  async enregistrer(soumettre: boolean): Promise<void> {
    const f = this.feuille()!;
    this.enCours.set(true);
    const r = await this.api.put<Feuille>(`feuilles-temps/semaine/${f.debut}`, {
      jours: f.jours.map(j => ({ heures: Number(j.heures) || 0, tache: j.tache || null })), commentaire: f.commentaire || null, soumettre
    });
    this.enCours.set(false);
    if (r) {
      this.afficher(r);
      this.chargerHistorique();
      this.api.info(soumettre ? 'Feuille envoyée aux RH.' : 'Brouillon enregistré.');
    }
  }

  private afficher(f: Feuille): void {
    this.feuille.set(f);
    this.recalculer();
  }

  private async chargerHistorique(): Promise<void> {
    this.historique.set(await this.api.get<Resume[]>('feuilles-temps') ?? []);
  }
}
