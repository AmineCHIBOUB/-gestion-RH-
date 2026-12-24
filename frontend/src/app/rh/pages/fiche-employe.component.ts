import { Component, OnInit, inject, signal } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { UI, ApiService } from '../../shared/ui';
import { DocumentsRhComponent } from './documents-rh.component';
import { Employe } from './employe';

@Component({
  selector: 'app-fiche-employe',
  imports: [UI, DocumentsRhComponent],
  template: `
    <div>
      @if (employe(); as e) {
        <div class="header"><h1>{{ e.prenom }} {{ e.nom }}</h1><div class="header-actions">
          <button class="btn btn-danger" (click)="supprimer(e)">Supprimer</button>
          <a mat-flat-button color="primary" [routerLink]="['/rh/employes', e.id, 'modifier']"><mat-icon>edit</mat-icon>Modifier</a></div></div>
        <div class="info-card"><div class="info-grid">
          <div class="info-item"><span class="label">Statut</span><span class="status-badge statut-{{ e.statut }}">{{ e.statut | libelle }}</span></div>
          <div class="info-item"><span class="label">Poste</span><span>{{ e.post?.titre || 'Non renseigné' }}</span></div>
          <div class="info-item"><span class="label">Département</span><span>{{ e.department?.name || 'Non renseigné' }}</span></div>
          <div class="info-item"><span class="label">Embauche</span><span>{{ e.date_embauche | date:'d MMMM y' }}</span></div>
          <div class="info-item"><span class="label">Salaire mensuel brut</span><span>{{ +e.salaire | currency:'EUR' }}</span></div>
          <div class="info-item"><span class="label">E-mail</span><span>{{ e.email }}</span></div>
          <div class="info-item"><span class="label">Téléphone</span><span>{{ e.telephone || 'Non renseigné' }}</span></div>
          <div class="info-item"><span class="label">Adresse</span><span>{{ e.adresse || 'Non renseignée' }}</span></div>
          <div class="info-item"><span class="label">Numéro de sécurité sociale</span><span>{{ e.numero_securite_sociale }}</span></div>
        </div></div>
        <app-documents-rh [employeId]="e.id" />
      }
      <a routerLink="/rh/employes">Tous les employés</a>
    </div>`
})
export class FicheEmployeComponent implements OnInit {
  private api = inject(ApiService);
  private route = inject(ActivatedRoute);
  private router = inject(Router);
  employe = signal<Employe | null>(null);

  async ngOnInit(): Promise<void> { this.employe.set(await this.api.get<Employe>(`admin/employes/${this.route.snapshot.paramMap.get('id')}`)); }

  async supprimer(e: Employe): Promise<void> {
    if (confirm(`Supprimer ${e.prenom} ${e.nom}, son compte, ses congés et ses présences ? Cette action est définitive.`) && await this.api.supprimer(`admin/employes/${e.id}`)) {
      this.api.info('Employé supprimé.');
      this.router.navigate(['/rh/employes']);
    }
  }
}
