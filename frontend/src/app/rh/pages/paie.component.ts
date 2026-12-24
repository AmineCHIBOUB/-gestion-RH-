import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Ligne { employe_id: number; employe: string; departement: string | null; bulletin: { id: number; statut: string; brut: number; retenue: number; primes: number; bonus: number; cotisations: number; impot: number; deductions: number; remboursements: number; net: number } | null; }
interface Element { id: number; employe_id: number; employe: string; nom: string; type: string; montant: number; }

/** Paie d'un mois : éléments variables, calcul, vérification, validation. */
@Component({
  selector: 'app-paie',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Paie de {{ premierJour() | date:'MMMM y' }}</h1><div class="header-actions">
        <button class="btn" (click)="decaler(-1)" aria-label="Mois précédent"><mat-icon>chevron_left</mat-icon></button>
        <button class="btn" (click)="decaler(1)" [disabled]="dernierMois()" aria-label="Mois suivant"><mat-icon>chevron_right</mat-icon></button>
        <button class="btn" (click)="exporter()" [disabled]="!calcules().length"><mat-icon>download</mat-icon>Exporter en CSV</button>
      </div></div>

      <div class="stats-grid">
        <div><div class="stat-value">{{ calcules().length }} sur {{ lignes().length }}</div><div class="stat-label">bulletins calculés</div></div>
        <div><div class="stat-value">{{ valides() }}</div><div class="stat-label">bulletins validés</div></div>
        <div><div class="stat-value">{{ totalNet() | currency:'EUR' }}</div><div class="stat-label">net à payer</div></div>
      </div>

      <div class="entete"><h2>Éléments variables</h2><button class="btn btn-sm" (click)="nouvelElement()" [disabled]="!lignes().length"><mat-icon>add</mat-icon>Ajouter</button></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Employé</th><th>Libellé</th><th>Type</th><th class="nombre">Montant</th><th></th></tr></thead>
          <tbody>@for (e of elements(); track e.id) {
            <tr><td><strong>{{ e.employe }}</strong></td><td>{{ e.nom }}</td><td>{{ e.type | libelle }}</td><td class="nombre">{{ e.montant | currency:'EUR' }}</td>
              <td class="fin"><button class="btn-icone" (click)="modifier(e)" [attr.aria-label]="'Modifier ' + e.nom"><mat-icon>edit</mat-icon></button><button class="btn-icone" (click)="supprimer(e)" [attr.aria-label]="'Supprimer ' + e.nom"><mat-icon>delete</mat-icon></button></td></tr>
          }</tbody>
        </table>
        @if (!elements().length) { <p class="no-data">Aucune prime, déduction ou remboursement ce mois-ci.</p> }
      </div>

      <div class="entete"><h2>Bulletins</h2><div class="header-actions">
        <button class="btn" (click)="calculer()" [disabled]="enCours()">{{ calcules().length ? 'Recalculer les brouillons' : 'Calculer les bulletins' }}</button>
        <button mat-flat-button color="primary" (click)="valider()" [disabled]="enCours() || !brouillons()">Valider {{ brouillons() }} {{ brouillons() > 1 ? 'bulletins' : 'bulletin' }}</button>
      </div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Employé</th><th class="nombre">Retenue absence</th><th class="nombre">Primes et bonus</th><th class="nombre">Brut</th><th class="nombre">Retenues</th><th class="nombre">Net</th><th>Statut</th><th></th></tr></thead>
          <tbody>@for (l of lignes(); track l.employe_id) {
            <tr><td><strong>{{ l.employe }}</strong><br><small class="text-muted">{{ l.departement }}</small></td>
              @if (l.bulletin; as b) {
                <td class="nombre">{{ b.retenue | currency:'EUR' }}</td><td class="nombre">{{ b.primes + b.bonus | currency:'EUR' }}</td><td class="nombre">{{ b.brut | currency:'EUR' }}</td>
                <td class="nombre">{{ b.cotisations + b.impot + b.deductions | currency:'EUR' }}</td><td class="nombre"><strong>{{ b.net | currency:'EUR' }}</strong></td>
                <td><span class="status-badge statut-{{ b.statut }}">{{ b.statut | libelle }}</span></td>
                <td class="fin"><button class="btn-icone" (click)="pdf(l)" [attr.aria-label]="'Télécharger le bulletin de ' + l.employe"><mat-icon>picture_as_pdf</mat-icon></button>
                  @if (b.statut === 'valide') { <button class="btn-icone" (click)="rouvrir(l)" title="Rouvrir pour corriger" [attr.aria-label]="'Rouvrir le bulletin de ' + l.employe"><mat-icon>lock_open</mat-icon></button> }</td>
              } @else { <td colspan="7" class="text-muted">Pas encore calculé</td> }
            </tr>
          }</tbody>
        </table>
        @if (!lignes().length) { <p class="no-data">Aucun employé ce mois-là.</p> }
      </div>
      <p class="text-muted">Le calcul tient compte des absences, des congés sans solde et des feuilles de temps validées. Les taux se règlent dans les paramètres. Il est simplifié : il ne remplace pas un logiciel de paie déclaré.</p>

      @if (edition(); as e) {
        <app-fenetre [titre]="e.id ? 'Modifier l’élément' : 'Ajouter un élément variable'" (fermer)="edition.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && enregistrer()">
            <div class="modal-body form-row">
              <div class="form-group"><label for="ee">Employé</label><select id="ee" name="employe_id" [(ngModel)]="e.employe_id" required>@for (l of lignes(); track l.employe_id) { <option [ngValue]="l.employe_id">{{ l.employe }}</option> }</select></div>
              <div class="form-group"><label for="et">Type</label><select id="et" name="type" [(ngModel)]="e.type" required>@for (t of types; track t) { <option [value]="t">{{ t | libelle }}</option> }</select></div>
              <div class="form-group"><label for="en">Libellé</label><input id="en" name="nom" [(ngModel)]="e.nom" required maxlength="150"></div>
              <div class="form-group"><label for="em">Montant (€)</label><input id="em" type="number" name="montant" min="0.01" step="0.01" [(ngModel)]="e.montant" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="edition.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="f.invalid">Enregistrer</button></div>
          </form>
        </app-fenetre>
      }
    </div>`
})
export class PaieComponent implements OnInit {
  private api = inject(ApiService);
  private maintenant = new Date();
  types = ['prime', 'bonus', 'deduction', 'remboursement'];
  premierJour = signal(new Date(this.maintenant.getFullYear(), this.maintenant.getMonth(), 1));
  lignes = signal<Ligne[]>([]);
  elements = signal<Element[]>([]);
  edition = signal<Partial<Element> | null>(null);
  enCours = signal(false);
  calcules = computed(() => this.lignes().filter(l => l.bulletin));
  brouillons = computed(() => this.calcules().filter(l => l.bulletin!.statut === 'brouillon').length);
  valides = computed(() => this.calcules().length - this.brouillons());
  totalNet = computed(() => this.calcules().reduce((s, l) => s + l.bulletin!.net, 0));
  dernierMois = computed(() => this.premierJour().getFullYear() === this.maintenant.getFullYear() && this.premierJour().getMonth() === this.maintenant.getMonth());

  private get periode() { return { mois: this.premierJour().getMonth() + 1, annee: this.premierJour().getFullYear() }; }

  ngOnInit(): void { this.charger(); }

  decaler(n: number): void {
    const d = this.premierJour();
    this.premierJour.set(new Date(d.getFullYear(), d.getMonth() + n, 1));
    this.charger();
  }

  async charger(): Promise<void> {
    const mois = this.premierJour();
    const [paie, elements] = await Promise.all([this.api.get<{ lignes: Ligne[] }>('rh/paie', this.periode), this.api.get<Element[]>('rh/paie/elements', this.periode)]);
    if (mois !== this.premierJour()) return; // le mois a changé entre-temps
    this.lignes.set(paie?.lignes ?? []);
    this.elements.set(elements ?? []);
  }

  async calculer(): Promise<void> {
    const r = await this.agir<{ calcules: number; lignes: Ligne[] }>('rh/paie/calculer');
    if (r) this.api.info(r.calcules ? `${r.calcules} bulletin(s) calculé(s). Vérifiez-les avant de valider.` : 'Tous les bulletins de ce mois sont déjà validés.');
  }

  async valider(): Promise<void> {
    if (!confirm(`Valider ${this.brouillons()} bulletin(s) ? Les employés seront prévenus et pourront les télécharger.`)) return;
    const r = await this.agir<{ valides: number; lignes: Ligne[] }>('rh/paie/valider');
    if (r) this.api.info(`${r.valides} bulletin(s) validé(s).`);
  }

  async rouvrir(l: Ligne): Promise<void> {
    if (confirm(`Rouvrir le bulletin de ${l.employe} ? Il ne sera plus visible par l’employé jusqu’à la prochaine validation.`)) this.agir(`rh/paie/${l.bulletin!.id}/rouvrir`);
  }

  modifier(e: Element): void { this.edition.set({ ...e }); }

  nouvelElement(): void { this.edition.set({ employe_id: this.lignes()[0].employe_id, type: 'prime', nom: '' }); }

  async enregistrer(): Promise<void> {
    const e = this.edition()!;
    const corps = { ...e, ...this.periode };
    if (await (e.id ? this.api.put(`rh/paie/elements/${e.id}`, corps) : this.api.post('rh/paie/elements', corps))) {
      this.edition.set(null);
      this.charger();
      this.api.info('Élément enregistré. Recalculez les brouillons pour en tenir compte.');
    }
  }

  async supprimer(e: Element): Promise<void> {
    if (confirm(`Supprimer « ${e.nom} » de ${e.employe} ?`) && await this.api.supprimer(`rh/paie/elements/${e.id}`)) this.charger();
  }

  pdf(l: Ligne): void { this.api.telecharger(`bulletins/${l.bulletin!.id}/download`, `bulletin ${l.employe} ${this.periode.annee}-${this.periode.mois}.pdf`); }

  exporter(): void { this.api.telecharger('rh/paie/export', `paie-${this.periode.annee}-${this.periode.mois}.csv`, this.periode); }

  private async agir<T extends { lignes: Ligne[] }>(url: string): Promise<T | null> {
    this.enCours.set(true);
    const r = await this.api.post<T>(url, this.periode);
    this.enCours.set(false);
    if (r) this.lignes.set(r.lignes);
    return r;
  }
}
