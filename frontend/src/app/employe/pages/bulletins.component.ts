import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Bulletin { id: number; mois: number; annee: number; periode: string; salaireBrut: number; salaireNet: number; }

@Component({
  selector: 'app-bulletins',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Mes bulletins de paie</h1>
        <select class="form-control annee" [ngModel]="annee()" (ngModelChange)="annee.set($event)" aria-label="Année"><option [ngValue]="0">Toutes les années</option>@for (a of annees(); track a) { <option [ngValue]="a">{{ a }}</option> }</select></div>
      @if (visibles().length) {
        <div class="stats-grid">
          <div><div class="stat-value">{{ total('salaireNet') | currency:'EUR' }}</div><div class="stat-label">net reçu</div></div>
          <div><div class="stat-value">{{ total('salaireBrut') | currency:'EUR' }}</div><div class="stat-label">brut</div></div>
          <div><div class="stat-value">{{ visibles().length }}</div><div class="stat-label">{{ visibles().length > 1 ? 'bulletins' : 'bulletin' }}</div></div>
        </div>
      }
      <div class="table-container">
        <table>
          <thead><tr><th>Mois</th><th class="nombre">Brut</th><th class="nombre">Net</th><th></th></tr></thead>
          <tbody>@for (b of visibles(); track b.id) {
            <tr><td><a [routerLink]="['/employe/bulletins', b.id]"><strong>{{ b.periode }}</strong></a></td><td class="nombre">{{ b.salaireBrut | currency:'EUR' }}</td><td class="nombre"><strong>{{ b.salaireNet | currency:'EUR' }}</strong></td>
              <td class="fin"><button class="btn btn-sm" (click)="telecharger(b)" [attr.aria-label]="'Télécharger le bulletin ' + b.periode"><mat-icon>download</mat-icon>PDF</button></td></tr>
          }</tbody>
        </table>
        @if (charge() && !visibles().length) { <p class="no-data">Votre premier bulletin apparaîtra ici dès que les RH l’auront validé.</p> }
      </div>
    </div>`,
  styles: `.annee { width: auto; }`
})
export class BulletinsComponent implements OnInit {
  private api = inject(ApiService);
  bulletins = signal<Bulletin[]>([]);
  charge = signal(false);
  annee = signal(0);
  annees = computed(() => [...new Set(this.bulletins().map(b => b.annee))]);
  visibles = computed(() => this.bulletins().filter(b => !this.annee() || b.annee === this.annee()));

  async ngOnInit(): Promise<void> {
    this.bulletins.set((await this.api.get<{ bulletins: Bulletin[] }>('bulletins/my-bulletins', { limit: 100 }))?.bulletins ?? []);
    this.charge.set(true);
  }

  total(champ: 'salaireNet' | 'salaireBrut'): number { return this.visibles().reduce((s, b) => s + b[champ], 0); }

  telecharger(b: Bulletin): void { this.api.telecharger(`bulletins/${b.id}/download`, `bulletin-${b.annee}-${String(b.mois).padStart(2, '0')}.pdf`); }
}
