import { Component, OnInit, inject } from '@angular/core';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MosaiqueComponent } from '../../../shared/mosaique/mosaique.component';
import { FriseMoisComponent } from '../../../shared/frise-mois/frise-mois.component';
import { UI, ApiService, jourLocal } from '../../../shared/ui';

@Component({
  selector: 'app-rh-dashboard',
  imports: [UI, MatProgressSpinnerModule, FriseMoisComponent, MosaiqueComponent],
  templateUrl: './rh-dashboard.component.html'
})
export class RhDashboardComponent implements OnInit {
  private api = inject(ApiService);
  statistiques = { totalEmployes: 0, employesActifs: 0, demandesCongesEnAttente: 0, pointagesAujourdhui: 0, feuilles: 0 };
  congesAValider: any[] = [];
  loading = true;

  async ngOnInit(): Promise<void> {
    const [employes, conges, jour, feuilles] = await Promise.all([
      this.api.get<{ data: { statut: string }[] }>('admin/employes'), this.api.get<any[]>('admin/conges/pending'),
      this.api.get<{ statut: string | null }[]>(`rh/presences/jour/${jourLocal()}`), this.api.get<unknown[]>('rh/feuilles-temps', { statut: 'soumise' })
    ]);
    this.statistiques = {
      totalEmployes: employes?.data.length ?? 0,
      employesActifs: employes?.data.filter(e => e.statut === 'actif').length ?? 0,
      demandesCongesEnAttente: conges?.length ?? 0,
      pointagesAujourdhui: jour?.filter(l => l.statut).length ?? 0,
      feuilles: feuilles?.length ?? 0
    };
    this.congesAValider = conges?.slice(0, 5) ?? [];
    this.loading = false;
  }
}
