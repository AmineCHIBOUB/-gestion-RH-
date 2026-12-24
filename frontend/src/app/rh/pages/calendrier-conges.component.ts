import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService, jourLocal } from '../../shared/ui';
import { joursFeries } from '../../shared/frise-mois/jours-feries';
import { Employe } from './employe';

interface Conge { id: number; employe_id: number; type_conge: string; date_debut: string; date_fin: string; statut: string; }

/** Planning du mois : une ligne par employé, une colonne par jour. */
@Component({
  selector: 'app-calendrier-conges',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Congés de {{ mois() | date:'MMMM y' }}</h1><div class="header-actions">
        <select class="form-control" [ngModel]="departement()" (ngModelChange)="departement.set($event)" aria-label="Département"><option value="">Tous les départements</option>@for (d of departements(); track d) { <option>{{ d }}</option> }</select>
        <button class="btn" (click)="decaler(-1)" aria-label="Mois précédent"><mat-icon>chevron_left</mat-icon></button>
        <button class="btn" (click)="decaler(0)">Aujourd’hui</button>
        <button class="btn" (click)="decaler(1)" aria-label="Mois suivant"><mat-icon>chevron_right</mat-icon></button>
      </div></div>
      <p class="legende"><span class="approuve"></span>Approuvé <span class="en_attente"></span>En attente <span class="ferme"></span>Week-end ou jour férié</p>
      <div class="table-container">
        <table>
          <thead><tr><th>Employé</th>@for (j of jours(); track j.cle) { <th [class.ferme]="j.ferme" [class.aujourdhui]="j.cle === aujourdhui" [title]="j.fete">{{ j.date | date:'EEEEE' }}<br><b>{{ j.date | date:'d' }}</b></th> }</tr></thead>
          <tbody>@for (l of lignes(); track l.nom) {
            <tr><td>{{ l.nom }}</td>@for (c of l.cases; track $index) { <td [class]="c.classe" [title]="c.titre">@if (c.titre) { <span class="masque">{{ c.titre }}</span> }</td> }</tr>
          }</tbody>
        </table>
      </div>
      <p>{{ absents() ? absents() + (absents() > 1 ? ' personnes ont' : ' personne a') + ' un congé approuvé ce mois-ci.' : 'Personne n’a de congé approuvé ce mois-ci.' }} <a routerLink="/rh/conges">Répondre aux demandes</a></p>
    </div>`,
  styles: `
    table { min-width: 900px; } th, td { position: relative; width: 30px; height: 40px; padding: 4px 0 !important; border-right: 1px solid var(--trait); text-align: center !important; }
    th { white-space: normal !important; } th:first-child, td:first-child { position: sticky; left: 0; z-index: 1; width: 190px; padding: 4px 16px !important; background: var(--papier); text-align: left !important; font-weight: 600; }
    .ferme { background: var(--brume) !important; } th.aujourdhui { background: var(--mimosa) !important; color: var(--encre) !important; }
    td.approuve, .legende .approuve { background: #5fb98a; } td.en_attente, .legende .en_attente { background: repeating-linear-gradient(-45deg, var(--mimosa) 0 5px, #fdf0c8 5px 10px); }
    .legende { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; } .legende span { width: 18px; height: 18px; border: 1px solid var(--trait); border-radius: 4px; } .legende span:not(:first-child) { margin-left: 12px; }
    .masque { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }`
})
export class CalendrierCongesComponent implements OnInit {
  private api = inject(ApiService);
  private types: Record<string, string> = { conge_paye: 'Congés payés', rtt: 'RTT', conge_sans_solde: 'Sans solde', conge_maladie: 'Maladie', conge_maternite: 'Maternité', conge_paternite: 'Paternité', formation: 'Formation' };
  aujourdhui = jourLocal();
  mois = signal(new Date(new Date().getFullYear(), new Date().getMonth(), 1));
  departement = signal('');
  private employes = signal<Employe[]>([]);
  private conges = signal<Conge[]>([]);
  departements = computed(() => [...new Set(this.employes().map(e => e.department?.name).filter(Boolean))].sort());

  jours = computed(() => {
    const m = this.mois();
    const fetes = joursFeries(m.getFullYear());
    return Array.from({ length: new Date(m.getFullYear(), m.getMonth() + 1, 0).getDate() }, (_, i) => {
      const date = new Date(m.getFullYear(), m.getMonth(), i + 1);
      const cle = jourLocal(date);
      const fete = fetes.get(cle) ?? '';
      return { date, cle, fete, ferme: !!fete || date.getDay() % 6 === 0 };
    });
  });

  lignes = computed(() => this.employes().filter(e => e.statut === 'actif' && (!this.departement() || e.department?.name === this.departement())).map(e => {
    const siens = this.conges().filter(c => c.employe_id === e.id && c.statut !== 'refuse');
    return {
      nom: `${e.prenom} ${e.nom}`,
      cases: this.jours().map(j => {
        const c = j.ferme ? undefined : siens.find(x => x.date_debut.slice(0, 10) <= j.cle && x.date_fin.slice(0, 10) >= j.cle);
        return { classe: j.ferme ? 'ferme' : c?.statut ?? '', titre: c ? `${this.types[c.type_conge] ?? c.type_conge}${c.statut === 'en_attente' ? ', en attente' : ''}` : j.fete };
      })
    };
  }));
  absents = computed(() => this.lignes().filter(l => l.cases.some(c => c.classe === 'approuve')).length);

  async ngOnInit(): Promise<void> {
    const [e, c] = await Promise.all([this.api.get<{ data: Employe[] }>('admin/employes'), this.api.get<Conge[]>('admin/conges')]);
    this.employes.set(e?.data ?? []);
    this.conges.set(c ?? []);
  }

  decaler(n: number): void {
    const base = n ? this.mois() : new Date();
    this.mois.set(new Date(base.getFullYear(), base.getMonth() + n, 1));
  }
}
