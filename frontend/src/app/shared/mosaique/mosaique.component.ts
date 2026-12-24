import { Component, Input, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';

interface Tuile {
  motif: string;
  x: number;
  y: number;
  fond: string;
  vetement?: string;
  peau?: string;
  cheveux?: string;
}

const MIMOSA = '#f7cb45', CORAIL = '#ec8063', CIEL = '#9fd3e0', PETROLE = '#17697f', MENTHE = '#a9d8b8', CREME = '#fbeecb', NUIT = '#0a3443';

/** L'équipe et ses outils : [motif, fond, vêtement, peau, cheveux]. */
const TUILES: [string, string, string?, string?, string?][] = [
  ['carre', MIMOSA, PETROLE, '#8d5a3b', NUIT], ['soleil', CIEL], ['chignon', CORAIL, CREME, '#f0c3a0', '#6b3a1e'],
  ['horloge', MENTHE], ['court', CIEL, CORAIL, '#e0a87e', NUIT], ['fiche', PETROLE],
  ['tasse', CREME], ['voile', MENTHE, PETROLE, '#d79a6e', CORAIL], ['calendrier', CORAIL],
  ['lunettes', CREME, CORAIL, '#f3cdb0', '#c9862f'], ['plante', MIMOSA], ['boucles', PETROLE, MIMOSA, '#6f4429', NUIT],
  ['court', CREME, PETROLE, '#f0c3a0', '#a5542a'], ['piece', CORAIL], ['carre', CIEL, MIMOSA, '#f3cdb0', '#3a2a22'],
  ['fiche', MIMOSA], ['boucles', MENTHE, CORAIL, '#a66b45', '#3a2a22'], ['soleil', PETROLE],
];

/** Mosaïque décorative de portraits et d'objets, en formes simples. */
@Component({
  selector: 'app-mosaique',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './mosaique.component.html',
  styles: [':host { display: block; overflow: hidden; } svg { display: block; width: 100%; height: 100%; }']
})
export class MosaiqueComponent implements OnInit {
  @Input() colonnes = 6;
  @Input() lignes = 3;
  /** Première tuile : permet d'afficher une autre équipe d'une page à l'autre. */
  @Input() depart = 0;

  tuiles: Tuile[] = [];

  ngOnInit(): void {
    this.tuiles = Array.from({ length: this.colonnes * this.lignes }, (_, i) => {
      const [motif, fond, vetement, peau, cheveux] = TUILES[(i + this.depart) % TUILES.length];
      return { motif, fond, vetement, peau, cheveux, x: (i % this.colonnes) * 100, y: Math.floor(i / this.colonnes) * 100 };
    });
  }

  estPortrait(t: Tuile): boolean {
    return !!t.peau;
  }
}
