import { Component, OnInit, inject, input, signal } from '@angular/core';
import { TYPES_FICHIERS, UI, ApiService } from '../../shared/ui';

interface Doc { id: number; nom: string; description: string | null; categorie: string; date: string; destinataire: string; lectures: number; }

/** Documents partagés. Dans la fiche d'un employé, seulement les siens. */
@Component({
  selector: 'app-documents-rh',
  imports: [UI],
  template: `
    <div>
      <div class="header">@if (employeId()) { <h2>Documents personnels</h2> } @else { <h1>Documents</h1> }<button mat-flat-button color="primary" (click)="nouveau()"><mat-icon>upload</mat-icon>Ajouter un document</button></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Document</th><th>Type</th>@if (!employeId()) { <th>Destinataire</th> }<th>Ajouté le</th><th class="nombre">Lectures</th><th></th></tr></thead>
          <tbody>@for (d of documents(); track d.id) {
            <tr><td><strong>{{ d.nom }}</strong><br><small class="text-muted">{{ d.description }}</small></td><td>{{ d.categorie | libelle }}</td>@if (!employeId()) { <td>{{ d.destinataire }}</td> }<td>{{ d.date | date:'dd/MM/yyyy' }}</td><td class="nombre">{{ d.lectures }}</td>
              <td class="fin"><button class="btn-icone" (click)="telecharger(d)" [attr.aria-label]="'Télécharger ' + d.nom"><mat-icon>download</mat-icon></button><button class="btn-icone" (click)="supprimer(d)" [attr.aria-label]="'Supprimer ' + d.nom"><mat-icon>delete</mat-icon></button></td></tr>
          }</tbody>
        </table>
        @if (charge() && !documents().length) { <p class="no-data">Aucun document.</p> }
      </div>
      @if (ajout(); as a) {
        <app-fenetre titre="Ajouter un document" (fermer)="ajout.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && envoyer()">
            <div class="modal-body form-row">
              <div class="form-group large"><label for="df">Fichier (10 Mo maximum)</label><input id="df" type="file" [accept]="types" (change)="choisir($event)" required></div>
              <div class="form-group"><label for="dc">Type</label><select id="dc" name="categorie" [(ngModel)]="a.categorie" required>@for (c of categories; track c) { <option [value]="c">{{ c | libelle }}</option> }</select></div>
              @if (!employeId()) {
                <div class="form-group"><label for="dd">Destinataire</label><select id="dd" name="cible" [(ngModel)]="a.cible"><option value="">Tout le monde</option>
                  <optgroup label="Un département">@for (d of departements(); track d.id) { <option [value]="'d' + d.id">{{ d.name }}</option> }</optgroup>
                  <optgroup label="Une seule personne">@for (e of employes(); track e.id) { <option [value]="'e' + e.id">{{ e.prenom }} {{ e.nom }}</option> }</optgroup></select></div>
              }
              <div class="form-group large"><label for="dx">Description</label><input id="dx" name="description" maxlength="500" [(ngModel)]="a.description"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="ajout.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="!fichier() || enCours()">Ajouter</button></div>
          </form>
        </app-fenetre>
      }
    </div>`,
  styles: `.large { flex-basis: 100% !important; } .table-container { margin-top: 24px; }`
})
export class DocumentsRhComponent implements OnInit {
  private api = inject(ApiService);
  employeId = input<number>();
  types = TYPES_FICHIERS;
  categories = ['contrat', 'reglement', 'formation', 'formulaire', 'note', 'autre'];
  documents = signal<Doc[]>([]);
  departements = signal<{ id: number; name: string }[]>([]);
  employes = signal<{ id: number; nom: string; prenom: string }[]>([]);
  fichier = signal<File | null>(null);
  charge = signal(false);
  enCours = signal(false);
  ajout = signal<{ categorie: string; cible: string; description: string } | null>(null);

  async ngOnInit(): Promise<void> {
    this.charger();
    if (this.employeId()) return;
    const [d, e] = await Promise.all([this.api.get<[]>('admin/departments'), this.api.get<{ data: [] }>('admin/employes')]);
    this.departements.set(d ?? []);
    this.employes.set(e?.data ?? []);
  }

  async charger(): Promise<void> { this.documents.set(await this.api.get<Doc[]>('rh/documents', { employe_id: this.employeId() }) ?? []); this.charge.set(true); }

  nouveau(): void { this.fichier.set(null); this.ajout.set({ categorie: this.employeId() ? 'contrat' : 'note', cible: '', description: '' }); }

  choisir(e: Event): void { this.fichier.set((e.target as HTMLInputElement).files?.[0] ?? null); }

  async envoyer(): Promise<void> {
    const { categorie, cible, description } = this.ajout()!;
    this.enCours.set(true);
    const r = await this.api.envoyer('rh/documents', { fichier: this.fichier(), categorie, description,
      employe_id: this.employeId() ?? (cible[0] === 'e' ? cible.slice(1) : null), departement_id: cible[0] === 'd' ? cible.slice(1) : null });
    this.enCours.set(false);
    if (r) { this.ajout.set(null); this.charger(); this.api.info('Document ajouté, les destinataires sont prévenus.'); }
  }

  telecharger(d: Doc): void { this.api.telecharger(`documents/${d.id}/telecharger`, d.nom); }

  async supprimer(d: Doc): Promise<void> {
    if (confirm(`Supprimer définitivement « ${d.nom} » ?`) && await this.api.supprimer(`rh/documents/${d.id}`)) this.charger();
  }
}
