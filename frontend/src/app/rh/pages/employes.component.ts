import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';
import { Employe } from './employe';

@Component({
  selector: 'app-employes',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Employés</h1><div class="header-actions">
        <button class="btn" (click)="exporter()"><mat-icon>download</mat-icon>Exporter en CSV</button>
        <a mat-flat-button color="primary" routerLink="/rh/employes/nouveau"><mat-icon>person_add</mat-icon>Nouvel employé</a>
      </div></div>
      <div class="filters-section"><div class="filters-row">
        <div class="filter-group"><label for="r">Rechercher</label><input id="r" type="search" placeholder="Nom, e-mail ou poste" [ngModel]="texte()" (ngModelChange)="texte.set($event)"></div>
        <div class="filter-group"><label for="d">Département</label><select id="d" [ngModel]="departement()" (ngModelChange)="departement.set($event)"><option value="">Tous</option>@for (d of departements(); track d) { <option>{{ d }}</option> }</select></div>
        <div class="filter-group"><label for="s">Statut</label><select id="s" [ngModel]="statut()" (ngModelChange)="statut.set($event)"><option value="">Tous</option>@for (s of statuts; track s) { <option [value]="s">{{ s | libelle }}</option> }</select></div>
      </div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Employé</th><th>Poste</th><th>Département</th><th>Embauche</th><th>Statut</th><th></th></tr></thead>
          <tbody>@for (e of visibles(); track e.id; let i = $index) {
            <tr><td><div class="employe-info"><i class="initiales ton-{{ e.id % 5 }}" aria-hidden="true">{{ e.prenom[0] }}{{ e.nom[0] }}</i><div><a [routerLink]="['/rh/employes', e.id]"><strong>{{ e.prenom }} {{ e.nom }}</strong></a><br><small class="text-muted">{{ e.email }}</small></div></div></td>
              <td>{{ e.post?.titre }}</td><td>{{ e.department?.name }}</td><td>{{ e.date_embauche | date:'dd/MM/yyyy' }}</td><td><span class="status-badge statut-{{ e.statut }}">{{ e.statut | libelle }}</span></td>
              <td class="fin"><a class="btn-icone" [routerLink]="['/rh/employes', e.id, 'modifier']" [attr.aria-label]="'Modifier ' + e.prenom + ' ' + e.nom"><mat-icon>edit</mat-icon></a></td></tr>
          }</tbody>
        </table>
        @if (charge() && !visibles().length) { <p class="no-data">{{ employes().length ? 'Aucun employé ne correspond.' : 'Ajoutez votre premier employé.' }}</p> }
      </div>
    </div>`
})
export class EmployesComponent implements OnInit {
  private api = inject(ApiService);
  statuts = ['actif', 'inactif', 'suspendu'];
  employes = signal<Employe[]>([]);
  charge = signal(false);
  texte = signal('');
  departement = signal('');
  statut = signal('');
  departements = computed(() => [...new Set(this.employes().map(e => e.department?.name).filter(Boolean))].sort());
  visibles = computed(() => this.employes().filter(e =>
    `${e.prenom} ${e.nom} ${e.email} ${e.post?.titre ?? ''}`.toLowerCase().includes(this.texte().trim().toLowerCase())
    && (!this.departement() || e.department?.name === this.departement()) && (!this.statut() || e.statut === this.statut())));

  async ngOnInit(): Promise<void> {
    this.employes.set((await this.api.get<{ data: Employe[] }>('admin/employes'))?.data ?? []);
    this.charge.set(true);
  }

  exporter(): void { this.api.telecharger('admin/employes/export', 'employes.csv'); }
}
