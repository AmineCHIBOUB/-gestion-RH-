import { Component, OnInit, inject, signal } from '@angular/core';
import { ActivatedRoute } from '@angular/router';
import { UI, ApiService } from '../../shared/ui';

type Bulletin = Record<'id' | 'mois' | 'annee', number> & Record<'salaire_base' | 'retenue_absence' | 'primes' | 'bonus' | 'cotisations_sociales' | 'impots' | 'deductions' | 'remboursements' | 'salaire_net' | 'heures_travaillees', string>;

@Component({
  selector: 'app-bulletin',
  imports: [UI],
  template: `
    <div>
      @if (bulletin(); as b) {
        <div class="header"><h1>Bulletin de {{ periode() | date:'MMMM y' }}</h1>
          <button mat-flat-button color="primary" (click)="telecharger()"><mat-icon>download</mat-icon>Télécharger le PDF</button></div>
        <div class="table-container"><table><tbody>
          @for (l of lignes(); track l.nom) { <tr [class.total]="l.total"><td>{{ l.nom }}</td><td class="nombre">{{ l.montant | currency:'EUR' }}</td></tr> }
        </tbody></table></div>
        <p class="text-muted">{{ +b.heures_travaillees | number:'1.0-2' }} heures comptées ce mois-ci.</p>
      } @else if (absent()) { <p class="no-data">Ce bulletin n’existe pas ou n’est pas encore validé.</p> }
      <a routerLink="/employe/bulletins">Tous mes bulletins</a>
    </div>`,
  styles: `.table-container { max-width: 640px; } .total td { font-weight: 700; background: var(--fond); }`
})
export class BulletinComponent implements OnInit {
  private api = inject(ApiService);
  private route = inject(ActivatedRoute);
  bulletin = signal<Bulletin | null>(null);
  absent = signal(false);
  periode = signal<Date | null>(null);
  lignes = signal<{ nom: string; montant: number; total?: boolean }[]>([]);

  async ngOnInit(): Promise<void> {
    const b = await this.api.get<Bulletin>(`bulletins/${this.route.snapshot.paramMap.get('id')}`);
    this.absent.set(!b);
    if (!b) return;
    const brut = +b.salaire_base - +b.retenue_absence + +b.primes + +b.bonus;
    this.periode.set(new Date(b.annee, b.mois - 1, 1));
    this.lignes.set([
      { nom: 'Salaire de base', montant: +b.salaire_base },
      { nom: 'Absences non payées', montant: -b.retenue_absence },
      { nom: 'Primes et heures supplémentaires', montant: +b.primes },
      { nom: 'Bonus', montant: +b.bonus },
      { nom: 'Salaire brut', montant: brut, total: true },
      { nom: 'Cotisations sociales', montant: -b.cotisations_sociales },
      { nom: 'Impôt sur le revenu', montant: -b.impots },
      { nom: 'Autres déductions', montant: -b.deductions },
      { nom: 'Remboursements', montant: +b.remboursements },
      { nom: 'Net à payer', montant: +b.salaire_net, total: true }
    ].filter(l => l.total || l.montant));
    this.bulletin.set(b);
  }

  telecharger(): void {
    const b = this.bulletin()!;
    this.api.telecharger(`bulletins/${b.id}/download`, `bulletin-${b.annee}-${String(b.mois).padStart(2, '0')}.pdf`);
  }
}
