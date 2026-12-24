import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Annonce { id: number; titre: string; contenu: string; type_annonce: string; priorite: string; statut: string; epinglee: boolean; date: string; date_fin: string | null; departement_id: number | null; lectures: number; }

@Component({
  selector: 'app-annonces-rh',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Annonces</h1><button mat-flat-button color="primary" (click)="nouvelle()"><mat-icon>add</mat-icon>Nouvelle annonce</button></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Annonce</th><th>Destinataires</th><th>Date</th><th class="nombre">Lectures</th><th>Statut</th><th></th></tr></thead>
          <tbody>@for (a of annonces(); track a.id) {
            <tr><td><strong>{{ a.titre }}</strong><br><small class="text-muted">{{ a.type_annonce | libelle }}{{ a.epinglee ? ', épinglée' : '' }}</small></td><td>{{ destinataires(a) }}</td><td>{{ a.date | date:'dd/MM/yyyy' }}</td><td class="nombre">{{ a.lectures }}</td>
              <td><span class="status-badge statut-{{ a.statut }}">{{ a.statut | libelle }}</span></td>
              <td class="fin"><button class="btn-icone" (click)="modifier(a)" [attr.aria-label]="'Modifier ' + a.titre"><mat-icon>edit</mat-icon></button><button class="btn-icone" (click)="supprimer(a)" [attr.aria-label]="'Supprimer ' + a.titre"><mat-icon>delete</mat-icon></button></td></tr>
          }</tbody>
        </table>
        @if (charge() && !annonces().length) { <p class="no-data">Aucune annonce publiée.</p> }
      </div>
      @if (edition(); as a) {
        <app-fenetre [titre]="a.id ? 'Modifier l’annonce' : 'Nouvelle annonce'" (fermer)="edition.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && enregistrer()">
            <div class="modal-body form-row">
              <div class="form-group large"><label for="at">Titre</label><input id="at" name="titre" [(ngModel)]="a.titre" required maxlength="150"></div>
              <div class="form-group large"><label for="ac">Texte</label><textarea id="ac" name="contenu" rows="5" [(ngModel)]="a.contenu" required maxlength="5000"></textarea></div>
              <div class="form-group"><label for="ay">Sujet</label><select id="ay" name="type" [(ngModel)]="a.type_annonce">@for (t of types; track t) { <option [value]="t">{{ t | libelle }}</option> }</select></div>
              <div class="form-group"><label for="ap">Priorité</label><select id="ap" name="priorite" [(ngModel)]="a.priorite">@for (p of priorites; track p) { <option [value]="p">{{ p | libelle }}</option> }</select></div>
              <div class="form-group"><label for="ad">Destinataires</label><select id="ad" name="departement" [(ngModel)]="a.departement_id"><option [ngValue]="null">Tout le monde</option>@for (d of departements(); track d.id) { <option [ngValue]="d.id">{{ d.name }}</option> }</select></div>
              <div class="form-group"><label for="af">Visible jusqu’au (facultatif)</label><input id="af" type="date" name="fin" [(ngModel)]="a.date_fin"></div>
              <div class="form-group"><label for="as">Statut</label><select id="as" name="statut" [(ngModel)]="a.statut">@for (s of statuts; track s) { <option [value]="s">{{ s | libelle }}</option> }</select></div>
              <label class="case"><input type="checkbox" name="epinglee" [(ngModel)]="a.epinglee"> Garder en haut de la liste</label>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="edition.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="f.invalid">Enregistrer</button></div>
          </form>
        </app-fenetre>
      }
    </div>`,
  styles: `.large { flex-basis: 100% !important; } .case { flex: 1 1 240px; padding: 8px 0; }`
})
export class AnnoncesRhComponent implements OnInit {
  private api = inject(ApiService);
  types = ['generale', 'rh', 'technique', 'securite', 'evenement', 'formation', 'urgente'];
  priorites = ['basse', 'normale', 'haute', 'urgente'];
  statuts = ['brouillon', 'publiee', 'archivee'];
  annonces = signal<Annonce[]>([]);
  departements = signal<{ id: number; name: string }[]>([]);
  charge = signal(false);
  edition = signal<Partial<Annonce> | null>(null);

  async ngOnInit(): Promise<void> {
    this.charger();
    this.departements.set(await this.api.get<[]>('admin/departments') ?? []);
  }

  async charger(): Promise<void> { this.annonces.set(await this.api.get<Annonce[]>('rh/annonces') ?? []); this.charge.set(true); }

  destinataires(a: Annonce): string { return a.departement_id ? this.departements().find(d => d.id === a.departement_id)?.name ?? '' : 'Tout le monde'; }

  modifier(a: Annonce): void { this.edition.set({ ...a }); }

  nouvelle(): void { this.edition.set({ titre: '', contenu: '', type_annonce: 'generale', priorite: 'normale', statut: 'publiee', departement_id: null, epinglee: false }); }

  async enregistrer(): Promise<void> {
    const a = this.edition()!;
    const corps = { ...a, date_fin: a.date_fin || null };
    if (await (a.id ? this.api.put(`rh/annonces/${a.id}`, corps) : this.api.post('rh/annonces', corps))) { this.edition.set(null); this.charger(); this.api.info('Annonce enregistrée.'); }
  }

  async supprimer(a: Annonce): Promise<void> {
    if (confirm(`Supprimer l’annonce « ${a.titre} » ?`) && await this.api.supprimer(`rh/annonces/${a.id}`)) this.charger();
  }
}
