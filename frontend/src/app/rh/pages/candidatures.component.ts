import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { UI, ApiService } from '../../shared/ui';

interface Candidature { id: number; offre_emploi_id: number; offre_emploi: { titre: string }; nom_candidat: string; prenom_candidat: string; email_candidat: string; telephone_candidat: string | null; lettre_motivation: string | null; statut: string; date_candidature: string; date_entretien: string | null; notes_rh: string | null; a_un_cv: boolean; }

interface Nouvelle { offre_emploi_id: number; prenom_candidat?: string; nom_candidat?: string; email_candidat?: string; telephone_candidat?: string; lettre_motivation?: string; cv?: File | null; }

/** Les candidatures en colonnes, de la réception à la réponse. */
@Component({
  selector: 'app-candidatures',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Candidatures</h1><div class="header-actions">
        <select class="form-control" [ngModel]="offre()" (ngModelChange)="offre.set($event)" aria-label="Offre"><option [ngValue]="0">Toutes les offres</option>@for (o of offres(); track o.id) { <option [ngValue]="o.id">{{ o.titre }}</option> }</select>
        <button mat-flat-button color="primary" (click)="ajouter()" [disabled]="!offres().length"><mat-icon>add</mat-icon>Ajouter une candidature</button>
      </div></div>
      <div class="etapes">
        @for (e of etapes; track e.statut) {
          <section>
            <h2>{{ e.titre }} <small>{{ par(e.statut).length }}</small></h2>
            @for (c of par(e.statut); track c.id) {
              <button type="button" class="carte" (click)="ouvrir(c)"><strong>{{ c.prenom_candidat }} {{ c.nom_candidat }}</strong><span>{{ c.offre_emploi.titre }}</span>
                <small>{{ c.date_entretien && e.statut === 'en_cours' ? 'Entretien le ' + (c.date_entretien | date:'d MMM à HH:mm') : 'Reçue le ' + (c.date_candidature | date:'d MMM') }}</small></button>
            } @empty { <p class="text-muted">Personne à cette étape.</p> }
          </section>
        }
      </div>
      @if (choisie(); as c) {
        <app-fenetre [titre]="c.prenom_candidat + ' ' + c.nom_candidat" (fermer)="choisie.set(null)">
          <form (ngSubmit)="enregistrer()">
            <div class="modal-body corps">
              <p><strong>{{ c.offre_emploi.titre }}</strong><br><a [href]="'mailto:' + c.email_candidat">{{ c.email_candidat }}</a>{{ c.telephone_candidat ? ', ' + c.telephone_candidat : '' }}</p>
              @if (c.lettre_motivation) { <p class="lettre">{{ c.lettre_motivation }}</p> }
              @if (c.a_un_cv) { <button type="button" class="btn" (click)="cv(c)"><mat-icon>download</mat-icon>Télécharger le CV</button> }
              <div class="form-row">
                <div class="form-group"><label for="cs">Étape</label><select id="cs" name="statut" [(ngModel)]="c.statut">@for (e of etapes; track e.statut) { <option [value]="e.statut">{{ e.titre }}</option> }</select></div>
                <div class="form-group"><label for="ce">Entretien</label><input id="ce" type="datetime-local" name="entretien" [(ngModel)]="c.date_entretien"></div>
              </div>
              <div class="form-group"><label for="cn">Notes internes</label><textarea id="cn" name="notes" rows="4" maxlength="5000" [(ngModel)]="c.notes_rh"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-danger" (click)="supprimer(c)">Supprimer</button><button mat-flat-button color="primary">Enregistrer</button></div>
          </form>
        </app-fenetre>
      }
      @if (nouvelle(); as n) {
        <app-fenetre titre="Ajouter une candidature" (fermer)="nouvelle.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && creer()">
            <div class="modal-body form-row">
              <div class="form-group large"><label for="no">Offre</label><select id="no" name="offre" [(ngModel)]="n.offre_emploi_id" required>@for (o of offres(); track o.id) { <option [ngValue]="o.id">{{ o.titre }}</option> }</select></div>
              <div class="form-group"><label for="np">Prénom</label><input id="np" name="prenom" [(ngModel)]="n.prenom_candidat" required maxlength="100"></div>
              <div class="form-group"><label for="nn">Nom</label><input id="nn" name="nom" [(ngModel)]="n.nom_candidat" required maxlength="100"></div>
              <div class="form-group"><label for="ne">E-mail</label><input id="ne" type="email" name="email" [(ngModel)]="n.email_candidat" required email></div>
              <div class="form-group"><label for="nt">Téléphone</label><input id="nt" type="tel" name="tel" [(ngModel)]="n.telephone_candidat" maxlength="20"></div>
              <div class="form-group large"><label for="nl">Lettre ou message</label><textarea id="nl" name="lettre" rows="3" [(ngModel)]="n.lettre_motivation" maxlength="5000"></textarea></div>
              <div class="form-group large"><label for="nc">CV (PDF ou Word, 5 Mo maximum)</label><input id="nc" type="file" accept=".pdf,.doc,.docx" (change)="fichier($event)"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="nouvelle.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="f.invalid">Ajouter</button></div>
          </form>
        </app-fenetre>
      }
    </div>`,
  styles: `
    .etapes { display: grid; grid-template-columns: repeat(4, minmax(210px, 1fr)); gap: 16px; overflow-x: auto; }
    section { display: grid; align-content: start; gap: 8px; min-height: 240px; padding: 14px; border-radius: var(--rayon); background: var(--brume); }
    h2 { font-size: 1rem; } h2 small { color: var(--texte-doux); font-weight: 500; }
    .carte { display: grid; gap: 2px; padding: 12px; border: 1px solid var(--trait); border-radius: 8px; background: var(--papier); color: inherit; font: inherit; text-align: left; cursor: pointer; }
    .carte:hover { border-color: var(--petrole); } .carte small { color: var(--texte-doux); }
    .corps { display: grid; gap: 16px; justify-items: start; } .corps > .form-row, .corps > .form-group { width: 100%; }
    .lettre { white-space: pre-line; max-width: 65ch; } .large { flex-basis: 100% !important; }`
})
export class CandidaturesComponent implements OnInit {
  private api = inject(ApiService);
  private route = inject(ActivatedRoute);
  etapes = [{ statut: 'nouvelle', titre: 'Reçues' }, { statut: 'en_cours', titre: 'En entretien' }, { statut: 'acceptee', titre: 'Acceptées' }, { statut: 'refusee', titre: 'Refusées' }];
  offres = signal<{ id: number; titre: string }[]>([]);
  toutes = signal<Candidature[]>([]);
  offre = signal(Number(this.route.snapshot.queryParamMap.get('offre')) || 0);
  choisie = signal<Candidature | null>(null);
  nouvelle = signal<Nouvelle | null>(null);
  private filtrees = computed(() => this.toutes().filter(c => !this.offre() || c.offre_emploi_id === this.offre()));

  async ngOnInit(): Promise<void> {
    this.charger();
    this.offres.set(await this.api.get<{ id: number; titre: string }[]>('rh/recrutement/offres') ?? []);
  }

  async charger(): Promise<void> { this.toutes.set(await this.api.get<Candidature[]>('rh/recrutement/candidatures') ?? []); }

  par(statut: string): Candidature[] { return this.filtrees().filter(c => c.statut === statut); }

  ouvrir(c: Candidature): void { this.choisie.set({ ...c }); }

  ajouter(): void { this.nouvelle.set({ offre_emploi_id: this.offre() || this.offres()[0].id }); }

  fichier(e: Event): void { this.nouvelle()!.cv = (e.target as HTMLInputElement).files?.[0] ?? null; }

  async creer(): Promise<void> {
    if (await this.api.envoyer('rh/recrutement/candidatures', { ...this.nouvelle()! })) { this.nouvelle.set(null); this.charger(); this.api.info('Candidature ajoutée.'); }
  }

  async enregistrer(): Promise<void> {
    const { id, statut, date_entretien, notes_rh } = this.choisie()!;
    if (await this.api.patch(`rh/recrutement/candidatures/${id}`, { statut, date_entretien: date_entretien || null, notes_rh })) { this.choisie.set(null); this.charger(); this.api.info('Candidature enregistrée.'); }
  }

  async supprimer(c: Candidature): Promise<void> {
    if (confirm(`Supprimer la candidature de ${c.prenom_candidat} ${c.nom_candidat} et son CV ?`) && await this.api.supprimer(`rh/recrutement/candidatures/${c.id}`)) { this.choisie.set(null); this.charger(); }
  }

  cv(c: Candidature): void { this.api.telecharger(`rh/recrutement/candidatures/${c.id}/cv`, `CV ${c.prenom_candidat} ${c.nom_candidat}`); }
}
