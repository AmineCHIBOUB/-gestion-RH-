import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Feuille { id: number; employe: string; semaine: number; debut: string; fin: string; statut: string; total: number; supplementaires: number; commentaire: string | null; jours: { date: string; heures: number; tache: string }[]; }

@Component({
  selector: 'app-feuilles-temps-rh',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Feuilles de temps</h1><div class="header-actions">
        <select class="form-control" [(ngModel)]="statut" (ngModelChange)="charger()" aria-label="Statut"><option value="soumise">À valider</option><option value="validee">Validées</option><option value="rejetee">À corriger</option><option value="">Toutes</option></select>
      </div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Employé</th><th>Semaine</th><th class="nombre">Heures</th><th class="nombre">Dont supplémentaires</th><th>Statut</th><th></th></tr></thead>
          <tbody>
            @for (f of feuilles(); track f.id) {
              <tr><td><strong>{{ f.employe }}</strong></td><td>{{ f.debut | date:'d MMM' }} au {{ f.fin | date:'d MMM y' }}</td><td class="nombre">{{ f.total | number }}</td><td class="nombre">{{ f.supplementaires | number }}</td>
                <td><span class="status-badge statut-{{ f.statut }}">{{ f.statut | libelle }}</span></td>
                <td class="fin"><button class="btn btn-sm" (click)="ouvrir(f)">{{ f.statut === 'soumise' ? 'Vérifier' : 'Voir' }}</button></td></tr>
            }
          </tbody>
        </table>
        @if (charge() && !feuilles().length) { <p class="no-data">{{ statut === 'soumise' ? 'Aucune feuille à valider.' : 'Aucune feuille de temps.' }}</p> }
      </div>
      @if (choisie(); as f) {
        <app-fenetre [titre]="f.employe + ', semaine ' + f.semaine" (fermer)="choisie.set(null)">
          <div class="modal-body">
            <table><tbody>@for (j of f.jours; track j.date) { <tr><td>{{ j.date | date:'EEEE d MMMM' }}</td><td>{{ j.tache }}</td><td class="nombre">{{ j.heures | number }} h</td></tr> }</tbody></table>
            @if (f.commentaire) { <p class="commentaire">« {{ f.commentaire }} »</p> }
            @if (f.statut === 'soumise') { <div class="form-group motif"><label for="motif">Ce qu’il faut corriger (obligatoire pour refuser)</label><textarea id="motif" rows="2" maxlength="500" [(ngModel)]="motif"></textarea></div> }
          </div>
          @if (f.statut === 'soumise') {
            <div class="modal-footer"><button class="btn btn-danger" [disabled]="!motif.trim()" (click)="decider(f, 'rejetee')">Demander une correction</button><button mat-flat-button color="primary" (click)="decider(f, 'validee')">Valider {{ f.total | number }} h</button></div>
          }
        </app-fenetre>
      }
    </div>`,
  styles: `.commentaire, .motif { margin-top: 16px; }`
})
export class FeuillesTempsComponent implements OnInit {
  private api = inject(ApiService);
  statut = 'soumise';
  motif = '';
  charge = signal(false);
  feuilles = signal<Feuille[]>([]);
  choisie = signal<Feuille | null>(null);

  ngOnInit(): void { this.charger(); }

  async charger(): Promise<void> {
    this.feuilles.set(await this.api.get<Feuille[]>('rh/feuilles-temps', { statut: this.statut }) ?? []);
    this.charge.set(true);
  }

  ouvrir(f: Feuille): void { this.motif = ''; this.choisie.set(f); }

  async decider(f: Feuille, decision: string): Promise<void> {
    if (await this.api.put(`rh/feuilles-temps/${f.id}/decision`, { decision, motif: this.motif || null })) {
      this.choisie.set(null);
      this.charger();
      this.api.info(decision === 'validee' ? 'Feuille validée.' : `${f.employe} est prévenu de la correction à faire.`);
    }
  }
}
