import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Conge { id: number; type_conge: string; date_debut: string; date_fin: string; nombre_jours: number; motif: string | null; statut: string; date_demande: string | null; employe?: { nom: string; prenom: string; post?: { titre: string } }; approbateur?: { name: string }; }

/** Demandes de congé : répondre à celles qui attendent, retrouver les autres. */
@Component({
  selector: 'app-conges-rh',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Demandes de congé</h1><button class="btn" (click)="exporter()"><mat-icon>download</mat-icon>Exporter en CSV</button></div>
      <div class="filters-section"><div class="filters-row">
        <div class="filter-group"><label for="s">Statut</label><select id="s" [ngModel]="statut()" (ngModelChange)="statut.set($event)"><option value="en_attente">En attente ({{ attente() }})</option><option value="approuve">Approuvées</option><option value="refuse">Refusées</option><option value="">Toutes</option></select></div>
        <div class="filter-group"><label for="t">Type</label><select id="t" [ngModel]="type()" (ngModelChange)="type.set($event)"><option value="">Tous</option>@for (t of types | keyvalue; track t.key) { <option [value]="t.key">{{ t.value }}</option> }</select></div>
        <div class="filter-group"><label for="r">Employé</label><input id="r" type="search" [ngModel]="texte()" (ngModelChange)="texte.set($event)" placeholder="Nom ou prénom"></div>
      </div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Employé</th><th>Type</th><th>Dates</th><th class="nombre">Jours</th><th>Motif</th><th>Statut</th><th></th></tr></thead>
          <tbody>@for (c of visibles(); track c.id) {
            <tr><td><strong>{{ c.employe?.prenom }} {{ c.employe?.nom }}</strong><br><small class="text-muted">{{ c.employe?.post?.titre }}</small></td><td>{{ types[c.type_conge] || c.type_conge }}</td>
              <td>{{ c.date_debut | date:'d MMM' }} au {{ c.date_fin | date:'d MMM y' }}</td><td class="nombre">{{ c.nombre_jours }}</td><td>{{ c.motif }}</td>
              <td><span class="status-badge statut-{{ c.statut }}">{{ statuts[c.statut] }}</span>@if (c.approbateur) { <br><small class="text-muted">par {{ c.approbateur.name }}</small> }</td>
              <td class="fin">@if (c.statut === 'en_attente') { <button class="btn btn-sm btn-danger" (click)="repondre(c, false)" [disabled]="enCours()">Refuser</button> <button class="btn btn-sm btn-primary" (click)="repondre(c, true)" [disabled]="enCours()">Approuver</button> }</td></tr>
          }</tbody>
        </table>
        @if (charge() && !visibles().length) { <p class="no-data">{{ statut() === 'en_attente' ? 'Aucune demande n’attend votre réponse.' : 'Aucune demande pour ces filtres.' }}</p> }
      </div>
    </div>`
})
export class CongesComponent implements OnInit {
  private api = inject(ApiService);
  types: Record<string, string> = { conge_paye: 'Congés payés', rtt: 'RTT', conge_sans_solde: 'Sans solde', conge_maladie: 'Maladie', conge_maternite: 'Maternité', conge_paternite: 'Paternité', formation: 'Formation' };
  statuts: Record<string, string> = { en_attente: 'En attente', approuve: 'Approuvé', refuse: 'Refusé' };
  conges = signal<Conge[]>([]);
  charge = signal(false);
  enCours = signal(false);
  statut = signal('en_attente');
  type = signal('');
  texte = signal('');
  attente = computed(() => this.conges().filter(c => c.statut === 'en_attente').length);
  visibles = computed(() => this.conges().filter(c => (!this.statut() || c.statut === this.statut()) && (!this.type() || c.type_conge === this.type())
    && `${c.employe?.prenom} ${c.employe?.nom}`.toLowerCase().includes(this.texte().trim().toLowerCase())));

  ngOnInit(): void { this.charger(); }

  async charger(): Promise<void> {
    this.conges.set(await this.api.get<Conge[]>('admin/conges') ?? []);
    this.charge.set(true);
  }

  async repondre(c: Conge, oui: boolean): Promise<void> {
    if (!oui && !confirm(`Refuser la demande de ${c.employe?.prenom} ${c.employe?.nom} ?`)) return;
    this.enCours.set(true);
    if (await this.api.put(`admin/conges/${c.id}/${oui ? 'approve' : 'reject'}`)) this.api.info(`Demande ${oui ? 'approuvée' : 'refusée'} : ${c.employe?.prenom} est prévenu(e).`);
    await this.charger();
    this.enCours.set(false);
  }

  exporter(): void { this.api.telecharger('rh/rapports/conges', 'conges.csv', { debut: '2000-01-01', fin: '2100-12-31', format: 'csv' }); }
}
