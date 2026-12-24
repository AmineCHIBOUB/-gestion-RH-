import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService, jourLocal } from '../../shared/ui';

interface Presence { id: number; employe_id: number; employe: string; date: string; statut: string; heure_entree: string | null; heure_sortie: string | null; pause: number; heures: number | null; commentaire: string | null; }

/** Registre des présences : filtrer, corriger, supprimer, exporter. */
@Component({
  selector: 'app-presences',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Suivi des présences</h1><div class="header-actions">
        <button class="btn" (click)="exporter()"><mat-icon>download</mat-icon>Exporter en CSV</button>
        <button mat-flat-button color="primary" (click)="ajouter()"><mat-icon>add</mat-icon>Ajouter une présence</button>
      </div></div>
      <div class="filters-section"><div class="filters-row">
        <div class="filter-group"><label for="debut">Du</label><input id="debut" type="date" [(ngModel)]="filtres.debut" (ngModelChange)="aller(1)"></div>
        <div class="filter-group"><label for="fin">Au</label><input id="fin" type="date" [(ngModel)]="filtres.fin" (ngModelChange)="aller(1)"></div>
        <div class="filter-group"><label for="employe">Employé</label><select id="employe" [(ngModel)]="filtres.employe_id" (ngModelChange)="aller(1)"><option value="">Tous</option>@for (e of employes(); track e.id) { <option [value]="e.id">{{ e.prenom }} {{ e.nom }}</option> }</select></div>
        <div class="filter-group"><label for="statut">Statut</label><select id="statut" [(ngModel)]="filtres.statut" (ngModelChange)="aller(1)"><option value="">Tous</option>@for (s of statuts; track s) { <option [value]="s">{{ s | libelle }}</option> }</select></div>
      </div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Date</th><th>Employé</th><th>Statut</th><th>Arrivée</th><th>Départ</th><th class="nombre">Heures</th><th>Commentaire</th><th></th></tr></thead>
          <tbody>
            @for (p of lignes(); track p.id) {
              <tr><td>{{ p.date | date:'EEE d MMM y' }}</td><td><strong>{{ p.employe }}</strong></td><td><span class="status-badge statut-{{ p.statut }}">{{ p.statut | libelle }}</span></td>
                <td>{{ p.heure_entree || '' }}</td><td>{{ p.heure_sortie || '' }}</td><td class="nombre">{{ p.heures === null ? '' : (p.heures | number) }}</td><td>{{ p.commentaire }}</td>
                <td class="fin"><button class="btn-icone" (click)="modifier(p)" [attr.aria-label]="'Corriger la présence de ' + p.employe"><mat-icon>edit</mat-icon></button><button class="btn-icone" (click)="supprimer(p)" [attr.aria-label]="'Supprimer la présence de ' + p.employe"><mat-icon>delete</mat-icon></button></td></tr>
            }
          </tbody>
        </table>
        @if (!lignes().length) { <p class="no-data">Aucune présence pour ces filtres.</p> }
      </div>
      @if (pages() > 1) {
        <div class="pagination"><button class="btn btn-sm" [disabled]="page() === 1" (click)="aller(page() - 1)">Précédent</button><span>Page {{ page() }} sur {{ pages() }}</span><button class="btn btn-sm" [disabled]="page() === pages()" (click)="aller(page() + 1)">Suivant</button></div>
      }
      @if (edition(); as p) {
        <app-fenetre [titre]="p.id ? 'Corriger la présence de ' + p.employe : 'Ajouter une présence'" (fermer)="edition.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && enregistrer()">
            <div class="modal-body form-row">
              @if (!p.id) {
                <div class="form-group"><label for="pe">Employé</label><select id="pe" name="employe_id" [(ngModel)]="p.employe_id" required>@for (e of employes(); track e.id) { <option [ngValue]="e.id">{{ e.prenom }} {{ e.nom }}</option> }</select></div>
                <div class="form-group"><label for="pd">Date</label><input id="pd" type="date" name="date" [(ngModel)]="p.date" [max]="aujourdhui" required></div>
              }
              <div class="form-group"><label for="ps">Statut</label><select id="ps" name="statut" [(ngModel)]="p.statut" required>@for (s of statuts; track s) { <option [value]="s">{{ s | libelle }}</option> }</select></div>
              @if (p.statut === 'present' || p.statut === 'retard') {
                <div class="form-group"><label for="pa">Arrivée</label><input id="pa" type="time" name="entree" [(ngModel)]="p.heure_entree"></div>
                <div class="form-group"><label for="pp">Départ</label><input id="pp" type="time" name="sortie" [(ngModel)]="p.heure_sortie"></div>
                <div class="form-group"><label for="pm">Pause (min)</label><input id="pm" type="number" min="0" max="240" name="pause" [(ngModel)]="p.pause"></div>
              }
              <div class="form-group"><label for="pc">Commentaire</label><input id="pc" name="commentaire" maxlength="500" [(ngModel)]="p.commentaire"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="edition.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="f.invalid">Enregistrer</button></div>
          </form>
        </app-fenetre>
      }
    </div>`
})
export class PresencesComponent implements OnInit {
  private api = inject(ApiService);
  aujourdhui = jourLocal();
  statuts = ['present', 'retard', 'absent', 'conge'];
  filtres = { debut: jourLocal(new Date(Date.now() - 30 * 864e5)), fin: this.aujourdhui, employe_id: '', statut: '' };
  employes = signal<{ id: number; nom: string; prenom: string }[]>([]);
  lignes = signal<Presence[]>([]);
  page = signal(1);
  pages = signal(1);
  edition = signal<Presence | null>(null);

  async ngOnInit(): Promise<void> {
    this.aller(1);
    this.employes.set((await this.api.get<{ data: [] }>('admin/employes'))?.data ?? []);
  }

  async aller(page: number): Promise<void> {
    const r = await this.api.get<{ lignes: Presence[]; pages: number }>('rh/presences', { ...this.filtres, page });
    if (!r) return;
    this.lignes.set(r.lignes); this.pages.set(r.pages); this.page.set(page);
  }

  ajouter(): void {
    this.edition.set({ id: 0, employe_id: this.employes()[0]?.id, employe: '', date: this.aujourdhui, statut: 'present', heure_entree: '09:00', heure_sortie: '17:00', pause: 60, heures: null, commentaire: '' });
  }

  modifier(p: Presence): void { this.edition.set({ ...p }); }

  async enregistrer(): Promise<void> {
    const p = this.edition()!;
    const r = p.id ? await this.api.put(`rh/presences/${p.id}`, p) : await this.api.post('rh/presences', p);
    if (r) { this.edition.set(null); this.aller(this.page()); this.api.info('Présence enregistrée.'); }
  }

  async supprimer(p: Presence): Promise<void> {
    if (confirm(`Supprimer la présence de ${p.employe} ?`) && await this.api.supprimer(`rh/presences/${p.id}`)) this.aller(this.page());
  }

  exporter(): void { this.api.telecharger('rh/presences/export', 'presences.csv', this.filtres); }
}
