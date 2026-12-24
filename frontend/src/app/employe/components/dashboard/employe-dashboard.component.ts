import { MosaiqueComponent } from '../../../shared/mosaique/mosaique.component';
import { FriseMoisComponent } from '../../../shared/frise-mois/frise-mois.component';
import { Component, OnInit } from '@angular/core';
import { RouterModule } from '@angular/router';
import { CommonModule } from '@angular/common';
import { MatCardModule } from '@angular/material/card';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressSpinnerModule } from '@angular/material/progress-spinner';
import { MatBadgeModule } from '@angular/material/badge';
import { MatListModule } from '@angular/material/list';
import { EmployeService } from '../../services/employe.service';
import { CongeEmployeService } from '../../services/conge-employe.service';
import { BulletinPaieService } from '../../services/bulletin-paie.service';

import { EmployeProfile } from '../../models/employe.model';
import { BulletinSummary } from '../../models/bulletin-paie.model';

@Component({
  selector: 'app-employe-dashboard',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    MatCardModule,
    MatButtonModule,
    MatIconModule,
    MatProgressSpinnerModule,
    MatBadgeModule,
    MatListModule,
    FriseMoisComponent,
    MosaiqueComponent
  ],
  templateUrl: './employe-dashboard.component.html'
})
export class EmployeDashboardComponent implements OnInit {
  profil?: EmployeProfile;
  congesEnAttente: any[] = []; // champs de l'API : date_debut, date_fin
  dernierBulletin?: BulletinSummary;
  soldeConges?: number;

  constructor(
    private employeService: EmployeService,
    private congeService: CongeEmployeService,
    private bulletinService: BulletinPaieService
  ) {}

  // Chaque bloc se charge seul : une erreur sur l'un ne bloque pas les autres
  ngOnInit(): void {
    const erreur = (e: unknown) => console.error('Accueil employé :', e);

    this.employeService.getMyProfile().subscribe({ next: profil => this.profil = profil, error: erreur });
    this.congeService.getSoldeConges().subscribe({ next: solde => this.soldeConges = solde.solde_restant, error: erreur });
    this.congeService.getMesConges().subscribe({
      next: ({ conges }) => this.congesEnAttente = conges.filter((c: any) => c.statut === 'en_attente'),
      error: erreur
    });
    this.bulletinService.getMesBulletins(1, 1).subscribe({ next: ({ bulletins }) => this.dernierBulletin = bulletins[0], error: erreur });
  }

  trackByCongeId(_index: number, conge: { id: number }): number {
    return conge.id;
  }
}
