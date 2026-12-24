import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Offre { id: number; titre: string; description: string; exigences: string | null; lieu_travail: string; type_contrat: string; salaire_min: number | null; salaire_max: number | null; date_publication: string; date_expiration: string | null; statut: string; candidatures_count: number; }

@Component({
  selector: 'app-offres',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Offres d’emploi</h1><button mat-flat-button color="primary" (click)="nouvelle()"><mat-icon>add</mat-icon>Nouvelle offre</button></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Offre</th><th>Contrat</th><th>Salaire annuel</th><th>Expire le</th><th>Candidatures</th><th>Statut</th><th></th></tr></thead>
          <tbody>@for (o of offres(); track o.id) {
            <tr><td><strong>{{ o.titre }}</strong><br><small class="text-muted">{{ o.lieu_travail }}</small></td><td>{{ o.type_contrat }}</td>
              <td>{{ o.salaire_min ? (o.salaire_min | currency:'EUR':'symbol':'1.0-0') : '' }}{{ o.salaire_max ? ' à ' + (o.salaire_max | currency:'EUR':'symbol':'1.0-0') : '' }}</td>
              <td>{{ o.date_expiration | date:'dd/MM/yyyy' }}</td><td><a routerLink="/rh/recrutement/candidatures" [queryParams]="{ offre: o.id }">{{ o.candidatures_count }} {{ o.candidatures_count > 1 ? 'candidatures' : 'candidature' }}</a></td>
              <td><span class="status-badge statut-{{ o.statut }}">{{ o.statut | libelle }}</span></td>
              <td class="fin"><button class="btn-icone" (click)="modifier(o)" [attr.aria-label]="'Modifier ' + o.titre"><mat-icon>edit</mat-icon></button><button class="btn-icone" (click)="supprimer(o)" [attr.aria-label]="'Supprimer ' + o.titre"><mat-icon>delete</mat-icon></button></td></tr>
          }</tbody>
        </table>
        @if (charge() && !offres().length) { <p class="no-data">Aucune offre. Créez la première pour suivre ses candidatures.</p> }
      </div>
      @if (edition(); as o) {
        <app-fenetre [titre]="o.id ? 'Modifier l’offre' : 'Nouvelle offre'" (fermer)="edition.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && enregistrer()">
            <div class="modal-body form-row">
              <div class="form-group large"><label for="ot">Titre</label><input id="ot" name="titre" [(ngModel)]="o.titre" required maxlength="150"></div>
              <div class="form-group"><label for="ol">Lieu</label><input id="ol" name="lieu" [(ngModel)]="o.lieu_travail" required maxlength="150"></div>
              <div class="form-group"><label for="oc">Contrat</label><select id="oc" name="contrat" [(ngModel)]="o.type_contrat" required><option>CDI</option><option>CDD</option><option>Stage</option><option>Freelance</option></select></div>
              <div class="form-group"><label for="omin">Salaire annuel minimum (€)</label><input id="omin" type="number" min="0" name="min" [(ngModel)]="o.salaire_min"></div>
              <div class="form-group"><label for="omax">Salaire annuel maximum (€)</label><input id="omax" type="number" min="0" name="max" [(ngModel)]="o.salaire_max"></div>
              <div class="form-group"><label for="oe">Expire le</label><input id="oe" type="date" name="expiration" [(ngModel)]="o.date_expiration"></div>
              <div class="form-group"><label for="os">Statut</label><select id="os" name="statut" [(ngModel)]="o.statut" required>@for (s of statuts; track s) { <option [value]="s">{{ s | libelle }}</option> }</select></div>
              <div class="form-group large"><label for="od">Description</label><textarea id="od" name="description" rows="4" [(ngModel)]="o.description" required maxlength="5000"></textarea></div>
              <div class="form-group large"><label for="ox">Profil recherché</label><textarea id="ox" name="exigences" rows="3" [(ngModel)]="o.exigences" maxlength="5000"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="edition.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="f.invalid">Enregistrer</button></div>
          </form>
        </app-fenetre>
      }
    </div>`,
  styles: `.large { flex-basis: 100% !important; }`
})
export class OffresComponent implements OnInit {
  private api = inject(ApiService);
  statuts = ['brouillon', 'publiee', 'fermee', 'pourvue'];
  offres = signal<Offre[]>([]);
  charge = signal(false);
  edition = signal<Partial<Offre> | null>(null);

  ngOnInit(): void { this.charger(); }

  async charger(): Promise<void> { this.offres.set(await this.api.get<Offre[]>('rh/recrutement/offres') ?? []); this.charge.set(true); }

  modifier(o: Offre): void { this.edition.set({ ...o }); }

  nouvelle(): void { this.edition.set({ titre: '', type_contrat: 'CDI', statut: 'brouillon', lieu_travail: '' }); }

  async enregistrer(): Promise<void> {
    const o = this.edition()!;
    const corps = { ...o, date_expiration: o.date_expiration || null };
    if (await (o.id ? this.api.put(`rh/recrutement/offres/${o.id}`, corps) : this.api.post('rh/recrutement/offres', corps))) { this.edition.set(null); this.charger(); this.api.info('Offre enregistrée.'); }
  }

  async supprimer(o: Offre): Promise<void> {
    if (confirm(`Supprimer l’offre « ${o.titre} » ?`) && await this.api.supprimer(`rh/recrutement/offres/${o.id}`)) this.charger();
  }
}
