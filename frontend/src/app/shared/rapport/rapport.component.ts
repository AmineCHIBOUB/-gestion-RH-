import { AfterViewChecked, Component, ElementRef, OnDestroy, ViewChild, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute } from '@angular/router';
import { BarController, BarElement, CategoryScale, Chart, LinearScale, Tooltip } from 'chart.js';
import { UI, ApiService, jourLocal } from '../ui';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

interface Rapport {
  chiffres: { libelle: string; valeur: number; unite: string }[];
  graphique: { titre: string; libelles: string[]; valeurs: number[] };
  colonnes: string[];
  lignes: (string | number)[][];
}

/** Page unique pour tous les rapports : la route indique lequel afficher. */
@Component({
  selector: 'app-rapport',
  imports: [UI],
  template: `
    <div>
      <div class="header">
        <h1>{{ titre() }}</h1>
        <button mat-raised-button (click)="exporter()" [disabled]="!rapport()"><mat-icon>download</mat-icon>Exporter en CSV</button>
      </div>
      <form class="filters-card" (ngSubmit)="charger()">
        <div class="filters-row">
          <div class="filter-group"><label for="debut">Du</label><input id="debut" type="date" name="debut" [(ngModel)]="debut" [max]="fin" required></div>
          <div class="filter-group"><label for="fin">Au</label><input id="fin" type="date" name="fin" [(ngModel)]="fin" [min]="debut" required></div>
          <button mat-flat-button color="primary">Afficher</button>
        </div>
      </form>
      @if (rapport(); as r) {
        <div class="stats-grid">
          @for (c of r.chiffres; track c.libelle) {
            <div><div class="stat-value">{{ c.valeur | number }}{{ c.unite ? ' ' + c.unite : '' }}</div><div class="stat-label">{{ c.libelle }}</div></div>
          }
        </div>
        @if (r.graphique.libelles.length) {
          <div class="chart-card">
            <h2>{{ r.graphique.titre }}</h2>
            <div class="toile"><canvas #toile role="img" [attr.aria-label]="resume()"></canvas></div>
          </div>
        }
        <div class="table-container">
          <table>
            <thead><tr>@for (c of r.colonnes; track $index) { <th [class.nombre]="numerique($index)">{{ c }}</th> }</tr></thead>
            <tbody>
              @for (l of visibles(); track $index) {
                <tr>@for (v of l; track $index) { <td [class.nombre]="numerique($index)">{{ estNombre(v) ? (v | number) : v }}</td> }</tr>
              }
            </tbody>
          </table>
          @if (!r.lignes.length) { <p class="no-data">Aucune donnée sur cette période.</p> }
        </div>
        @if (r.lignes.length > limite()) { <button class="btn" (click)="limite.set(limite() + 100)">Afficher plus de lignes ({{ r.lignes.length - limite() }} restantes)</button> }
      } @else if (chargement()) { <p class="loading">Chargement du rapport…</p> }
    </div>`,
  styles: `.toile { position: relative; height: 280px; margin-top: 16px; }`
})
export class RapportComponent implements AfterViewChecked, OnDestroy {
  private api = inject(ApiService);
  private route = inject(ActivatedRoute);

  @ViewChild('toile') toile?: ElementRef<HTMLCanvasElement>;
  titre = signal('');
  rapport = signal<Rapport | null>(null);
  chargement = signal(false);
  limite = signal(50);
  visibles = computed(() => this.rapport()?.lignes.slice(0, this.limite()) ?? []);
  resume = computed(() => {
    const g = this.rapport()?.graphique;
    return g ? `${g.titre} : ` + g.libelles.map((l, i) => `${l} ${g.valeurs[i]}`).join(', ') : '';
  });
  debut = `${new Date().getFullYear()}-01-01`;
  fin = jourLocal();
  private url = '';
  private demande = 0;
  private graphique?: Chart;
  private dessine?: Rapport;

  constructor() {
    // En janvier, l'année en cours est presque vide : on montre les douze derniers mois
    const ilYaUnAn = new Date();
    ilYaUnAn.setMonth(ilYaUnAn.getMonth() - 11, 1);
    if (jourLocal(ilYaUnAn) < this.debut) this.debut = jourLocal(ilYaUnAn);

    this.route.data.pipe(takeUntilDestroyed()).subscribe(d => {
      this.titre.set(d['titre']);
      this.url = d['rapport'];
      this.charger();
    });
  }

  async charger(): Promise<void> {
    const numero = ++this.demande;
    this.chargement.set(true);
    this.limite.set(50);
    const r = await this.api.get<Rapport>(this.url, { debut: this.debut, fin: this.fin });
    if (numero !== this.demande) return; // une demande plus récente est partie
    this.rapport.set(r);
    this.chargement.set(false);
  }

  exporter(): void {
    this.api.telecharger(this.url, `${this.url.split('/').pop()}.csv`, { debut: this.debut, fin: this.fin, format: 'csv' });
  }

  estNombre(v: unknown): v is number {
    return typeof v === 'number';
  }

  numerique(i: number): boolean {
    return typeof this.rapport()?.lignes[0]?.[i] === 'number';
  }

  ngAfterViewChecked(): void {
    const r = this.rapport();
    if (!r || r === this.dessine || !this.toile) return;
    this.dessine = r;
    this.graphique?.destroy();
    this.graphique = new Chart(this.toile.nativeElement, {
      type: 'bar',
      data: { labels: r.graphique.libelles, datasets: [{ data: r.graphique.valeurs, backgroundColor: '#0e5a70', borderRadius: 4, maxBarThickness: 48 }] },
      options: {
        maintainAspectRatio: false, animation: false, locale: 'fr',
        font: { family: 'Hanken Grotesk Variable, sans-serif', size: 13 },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#d3dfe3' }, ticks: { maxTicksLimit: 6 } } }
      }
    });
  }

  ngOnDestroy(): void {
    this.graphique?.destroy();
  }
}
