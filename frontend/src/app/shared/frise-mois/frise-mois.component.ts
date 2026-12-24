import { Component, Input, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { cleJour, joursFeries } from './jours-feries';

interface Jour {
  date: Date;
  repos: boolean;
  aujourdhui: boolean;
  ferie?: string;
}

/** Le mois en cours : week-ends, jours fériés, aujourd'hui et jours ouvrés restants. */
@Component({
  selector: 'app-frise-mois',
  standalone: true,
  imports: [CommonModule],
  template: `
    <section class="frise" [class.sombre]="sombre" [attr.aria-label]="'Calendrier de ' + (mois | date:'MMMM y')">
      <header>
        <h2>{{ mois | date:'MMMM y' | titlecase }}</h2>
        <p>
          {{ restants }} {{ restants > 1 ? 'jours ouvrés restants' : 'jour ouvré restant' }}<ng-container *ngIf="feries.length">, hors <span *ngFor="let f of feries; last as fin">{{ f.ferie }} le {{ f.date | date:'d' }}{{ fin ? '' : ', ' }}</span>
          </ng-container>
        </p>
      </header>
      <div class="semaine" *ngIf="sombre" aria-hidden="true"><span *ngFor="let l of ['L', 'M', 'M', 'J', 'V', 'S', 'D']">{{ l }}</span></div>
      <ol>
        <li *ngFor="let j of jours; first as debut" [style.grid-column-start]="sombre && debut ? colonne : null" [class.repos]="j.repos" [class.ferie]="j.ferie" [class.aujourdhui]="j.aujourdhui"
            [attr.aria-current]="j.aujourdhui ? 'date' : null" [title]="(j.date | date:'EEEE d MMMM') + (j.ferie ? ', ' + j.ferie : '')">
          <span aria-hidden="true">{{ j.date | date:'EEEEE' }}</span>
          <b>{{ j.date.getDate() }}</b>
        </li>
      </ol>
    </section>
  `,
  styleUrls: ['./frise-mois.component.css']
})
export class FriseMoisComponent implements OnInit {
  /** Version claire sur fond foncé, pour la page de connexion. */
  @Input() sombre = false;

  mois = new Date();
  jours: Jour[] = [];
  feries: Jour[] = [];
  restants = 0;
  /** Colonne du 1er du mois quand les semaines commencent le lundi. */
  colonne = 1;

  ngOnInit(): void {
    const auj = new Date();
    const annee = auj.getFullYear(), mois = auj.getMonth();
    const feries = joursFeries(annee);
    const nombre = new Date(annee, mois + 1, 0).getDate();

    this.jours = Array.from({ length: nombre }, (_, i) => {
      const date = new Date(annee, mois, i + 1);
      const ferie = feries.get(cleJour(date));
      return { date, ferie, repos: date.getDay() % 6 === 0 || !!ferie, aujourdhui: i + 1 === auj.getDate() };
    });
    this.colonne = (new Date(annee, mois, 1).getDay() + 6) % 7 + 1;
    this.feries = this.jours.filter(j => j.ferie);
    this.restants = this.jours.filter(j => !j.repos && j.date.getDate() >= auj.getDate()).length;
  }
}
