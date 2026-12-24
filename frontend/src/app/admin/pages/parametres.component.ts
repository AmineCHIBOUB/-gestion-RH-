import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Parametres {
  entreprise: { nom: string; email: string; telephone: string; adresse: string; jours_conges: number };
  paie: { taux_cotisations: number; taux_impot: number; heures_semaine: number; majoration_1: number; majoration_2: number };
}

@Component({
  selector: 'app-parametres',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Paramètres</h1></div>
      @if (p(); as p) {
        <form #e="ngForm" class="form-section" (ngSubmit)="e.valid && enregistrer('entreprise')">
          <h2>Entreprise</h2><p class="text-muted">Ces informations apparaissent sur les bulletins de paie.</p>
          <div class="form-row">
            <div class="form-group"><label for="nom">Nom</label><input id="nom" name="nom" [(ngModel)]="p.entreprise.nom" required maxlength="150"></div>
            <div class="form-group"><label for="email">E-mail</label><input id="email" type="email" name="email" [(ngModel)]="p.entreprise.email" email></div>
            <div class="form-group"><label for="tel">Téléphone</label><input id="tel" name="telephone" [(ngModel)]="p.entreprise.telephone" maxlength="30"></div>
            <div class="form-group"><label for="adresse">Adresse</label><input id="adresse" name="adresse" [(ngModel)]="p.entreprise.adresse" maxlength="300"></div>
            <div class="form-group"><label for="jours">Congés payés par an (jours)</label><input id="jours" type="number" min="0" max="60" name="jours" [(ngModel)]="p.entreprise.jours_conges" required></div>
          </div>
          <div class="form-actions"><button mat-flat-button color="primary" [disabled]="e.invalid">Enregistrer l’entreprise</button></div>
        </form>
        <form #f="ngForm" class="form-section" (ngSubmit)="f.valid && enregistrer('paie')">
          <h2>Paie</h2><p class="text-muted">Appliqué au prochain calcul. Les bulletins déjà validés ne changent pas.</p>
          <div class="form-row">
            <div class="form-group"><label for="cot">Cotisations salariales (%)</label><input id="cot" type="number" step="0.01" min="0" max="60" name="cot" [(ngModel)]="p.paie.taux_cotisations" required></div>
            <div class="form-group"><label for="imp">Impôt sur le revenu (%)</label><input id="imp" type="number" step="0.01" min="0" max="45" name="imp" [(ngModel)]="p.paie.taux_impot" required></div>
            <div class="form-group"><label for="hs">Heures par semaine</label><input id="hs" type="number" step="0.5" min="1" max="48" name="hs" [(ngModel)]="p.paie.heures_semaine" required></div>
            <div class="form-group"><label for="m1">Majoration des 8 premières heures sup. (%)</label><input id="m1" type="number" min="0" max="200" name="m1" [(ngModel)]="p.paie.majoration_1" required></div>
            <div class="form-group"><label for="m2">Majoration des suivantes (%)</label><input id="m2" type="number" min="0" max="200" name="m2" [(ngModel)]="p.paie.majoration_2" required></div>
          </div>
          <div class="form-actions"><button mat-flat-button color="primary" [disabled]="f.invalid">Enregistrer la paie</button></div>
        </form>
      }
    </div>`,
  styles: `.form-row { margin-top: 16px; } .form-actions { margin-top: 16px; }`
})
export class ParametresComponent implements OnInit {
  private api = inject(ApiService);
  p = signal<Parametres | null>(null);
  async ngOnInit(): Promise<void> { this.p.set(await this.api.get<Parametres>('admin/settings')); }
  async enregistrer(cle: 'entreprise' | 'paie'): Promise<void> {
    if (await this.api.put(`admin/settings/${cle}`, this.p()![cle])) this.api.info('Paramètres enregistrés.');
  }
}
