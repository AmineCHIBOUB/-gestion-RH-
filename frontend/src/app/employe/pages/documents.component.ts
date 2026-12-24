import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Doc { id: number; nom: string; description: string | null; categorie: string; taille: number; date: string; personnel: boolean; lu: boolean; }

@Component({
  selector: 'app-mes-documents',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Mes documents</h1></div>
      <div class="filters-section"><div class="filters-row"><div class="filter-group">
        <label for="recherche">Rechercher</label><input id="recherche" type="search" [ngModel]="texte()" (ngModelChange)="texte.set($event)" placeholder="Nom du document">
      </div></div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Document</th><th>Type</th><th>Partage</th><th>Ajouté le</th><th></th></tr></thead>
          <tbody>
            @for (d of visibles(); track d.id) {
              <tr>
                <td><strong>{{ d.nom }}</strong>@if (!d.lu) { <span class="badge nouveau">Nouveau</span> }<br><small class="text-muted">{{ d.description }}</small></td>
                <td>{{ d.categorie | libelle }}</td>
                <td>{{ d.personnel ? 'Vous seul et les RH' : 'Collègues' }}</td>
                <td>{{ d.date | date:'dd/MM/yyyy' }}</td>
                <td class="fin"><button class="btn btn-sm" (click)="telecharger(d)" [attr.aria-label]="'Télécharger ' + d.nom"><mat-icon>download</mat-icon>Télécharger</button></td>
              </tr>
            }
          </tbody>
        </table>
        @if (charge() && !visibles().length) { <p class="no-data">{{ texte() ? 'Aucun document ne correspond.' : 'Aucun document partagé avec vous.' }}</p> }
      </div>
    </div>`,
  styles: `.nouveau { margin-left: 8px; background: var(--mimosa); }`
})
export class DocumentsComponent implements OnInit {
  private api = inject(ApiService);
  documents = signal<Doc[]>([]);
  texte = signal('');
  charge = signal(false);
  visibles = computed(() => this.documents().filter(d => `${d.nom} ${d.description ?? ''}`.toLowerCase().includes(this.texte().toLowerCase())));

  async ngOnInit(): Promise<void> {
    this.documents.set(await this.api.get<Doc[]>('documents') ?? []);
    this.charge.set(true);
  }

  async telecharger(d: Doc): Promise<void> {
    await this.api.telecharger(`documents/${d.id}/telecharger`, d.nom);
    this.documents.update(l => l.map(x => x.id === d.id ? { ...x, lu: true } : x));
  }
}
