import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Annonce { id: number; titre: string; contenu: string; type_annonce: string; priorite: string; epinglee: boolean; date: string; auteur: string; lue: boolean; }

@Component({
  selector: 'app-annonces',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Annonces</h1></div>
      @for (a of annonces(); track a.id) {
        <article class="info-card" [class.non-lue]="!a.lue">
          <header><h2>{{ a.titre }}</h2>
            <span class="badges">
              @if (a.epinglee) { <span class="badge">Épinglée</span> }
              @if (a.priorite === 'haute' || a.priorite === 'urgente') { <span class="badge statut-rejetee">{{ a.priorite | libelle }}</span> }
              <span class="badge">{{ a.type_annonce | libelle }}</span>
            </span>
          </header>
          <p class="texte">{{ a.contenu }}</p>
          <footer><small class="text-muted">{{ a.date | date:'d MMMM y' }}{{ a.auteur ? ', ' + a.auteur : '' }}</small>
            @if (!a.lue) { <button class="btn btn-sm" (click)="lire(a)">Marquer comme lue</button> }
          </footer>
        </article>
      } @empty { <p class="no-data">{{ charge() ? 'Aucune annonce pour le moment.' : 'Chargement…' }}</p> }
    </div>`,
  styles: `
    article { display: grid; gap: 12px; } article + article { margin-top: 12px; }
    .non-lue { border-left: 4px solid var(--mimosa) !important; }
    header, footer { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .badges { display: flex; gap: 6px; } .texte { max-width: 70ch; white-space: pre-line; }`
})
export class AnnoncesComponent implements OnInit {
  private api = inject(ApiService);
  annonces = signal<Annonce[]>([]);
  charge = signal(false);

  async ngOnInit(): Promise<void> {
    this.annonces.set(await this.api.get<Annonce[]>('annonces') ?? []);
    this.charge.set(true);
  }

  async lire(a: Annonce): Promise<void> {
    if (await this.api.post(`annonces/${a.id}/lue`)) this.annonces.update(l => l.map(x => x.id === a.id ? { ...x, lue: true } : x));
  }
}
