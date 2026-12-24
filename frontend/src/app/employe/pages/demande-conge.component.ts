import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { joursFeries } from '../../shared/frise-mois/jours-feries';
import { UI, ApiService, jourLocal } from '../../shared/ui';

@Component({
  selector: 'app-demande-conge',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Demander un congé</h1></div>
      <form #f="ngForm" class="form-section" (ngSubmit)="f.valid && jours() && envoyer()">
        <div class="form-group"><label for="type">Type de congé</label><select id="type" name="type" [ngModel]="type()" (ngModelChange)="type.set($event)" required>@for (t of types; track t.id) { <option [value]="t.id">{{ t.nom }}</option> }</select></div>
        <div class="form-row">
          <div class="form-group"><label for="debut">Premier jour</label><input id="debut" type="date" name="debut" [min]="type() === 'conge_maladie' ? '' : aujourdhui" [ngModel]="debut()" (ngModelChange)="choisirDebut($event)" required></div>
          <div class="form-group"><label for="fin">Dernier jour</label><input id="fin" type="date" name="fin" [min]="debut()" [ngModel]="fin()" (ngModelChange)="fin.set($event)" required></div>
        </div>
        <p class="compte" role="status">
          @if (debut() && fin()) {
            <strong>{{ jours() }} {{ jours() > 1 ? 'jours' : 'jour' }}</strong> hors week-ends et jours fériés.
            @if (type() === 'conge_paye' && solde() !== null) {
              @if (jours() > solde()!) { Votre solde est de {{ solde() }} jours : les RH décideront. } @else { Il vous restera {{ solde()! - jours() }} jours. }
            }
          } @else if (solde() !== null) { Il vous reste <strong>{{ solde() }} jours</strong> de congés payés cette année. }
        </p>
        <div class="form-group"><label for="motif">Motif (facultatif)</label><textarea id="motif" name="motif" rows="3" maxlength="1000" [(ngModel)]="motif"></textarea></div>
        <div class="form-actions"><a class="btn" routerLink="/employe/conges">Annuler</a><button mat-flat-button color="primary" [disabled]="f.invalid || !jours() || enCours()">Envoyer la demande</button></div>
      </form>
    </div>`,
  styles: `form { display: grid; gap: 18px; max-width: 640px; } .compte { padding: 12px 16px; border-radius: 8px; background: var(--petrole-pale); }`
})
export class DemandeCongeComponent implements OnInit {
  private api = inject(ApiService);
  private router = inject(Router);
  aujourdhui = jourLocal();
  types = [{ id: 'conge_paye', nom: 'Congés payés' }, { id: 'rtt', nom: 'RTT' }, { id: 'conge_maladie', nom: 'Maladie' }, { id: 'conge_maternite', nom: 'Maternité' }, { id: 'conge_paternite', nom: 'Paternité' }, { id: 'formation', nom: 'Formation' }, { id: 'conge_sans_solde', nom: 'Sans solde' }];
  type = signal('conge_paye');
  debut = signal('');
  fin = signal('');
  motif = '';
  solde = signal<number | null>(null);
  enCours = signal(false);
  // Même calcul que l'API, qui reste seule à décider
  jours = computed(() => {
    if (!this.debut() || !this.fin() || this.fin() < this.debut()) return 0;
    let n = 0;
    const dernier = new Date(this.fin() + 'T12:00');
    for (let d = new Date(this.debut() + 'T12:00'), i = 0; d <= dernier && i < 800; d.setDate(d.getDate() + 1), i++) {
      if (d.getDay() % 6 !== 0 && !joursFeries(d.getFullYear()).has(jourLocal(d))) n++;
    }
    return n;
  });

  async ngOnInit(): Promise<void> {
    this.solde.set((await this.api.get<{ solde_restant: number }>('admin/conges/my-balance'))?.solde_restant ?? null);
  }

  choisirDebut(jour: string): void {
    this.debut.set(jour);
    if (!this.fin() || this.fin() < jour) this.fin.set(jour);
  }

  async envoyer(): Promise<void> {
    this.enCours.set(true);
    const r = await this.api.post('admin/conges', { type_conge: this.type(), date_debut: this.debut(), date_fin: this.fin(), motif: this.motif || null });
    this.enCours.set(false);
    if (r) { this.api.info('Demande envoyée aux RH.'); this.router.navigate(['/employe/conges']); }
  }
}
