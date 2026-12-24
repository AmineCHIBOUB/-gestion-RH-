import { Component, ElementRef, HostListener, ViewChild, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NavigationEnd, Router, RouterModule } from '@angular/router';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { filter } from 'rxjs/operators';
import { MatIconModule } from '@angular/material/icon';
import { AuthService } from '../../core/services/auth.service';
import { ESPACES, Groupe } from './navigation';

/** Cadre commun à toutes les pages connectées : menu latéral et contenu. */
@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [CommonModule, RouterModule, MatIconModule],
  templateUrl: './shell.component.html',
  styleUrls: ['./shell.component.css']
})
export class ShellComponent {
  private router = inject(Router);
  private auth = inject(AuthService);

  @ViewChild('contenu') contenu!: ElementRef<HTMLElement>;
  @ViewChild('bascule') bascule!: ElementRef<HTMLButtonElement>;

  utilisateur$ = this.auth.user$;
  espace = ESPACES['employe'];
  /** L'administrateur peut aussi travailler dans l'espace RH. */
  autreEspace?: { nom: string; route: string };
  groupeOuvert = '';
  menuMobile = false;

  constructor() {
    this.actualiser(this.router.url);
    this.router.events
      .pipe(filter(e => e instanceof NavigationEnd), takeUntilDestroyed())
      .subscribe(e => {
        this.actualiser((e as NavigationEnd).urlAfterRedirects);
        this.menuMobile = false;
        this.contenu?.nativeElement.scrollTo(0, 0);
      });
  }

  basculer(groupe: Groupe): void {
    this.groupeOuvert = this.groupeOuvert === groupe.titre ? '' : groupe.titre;
  }

  @HostListener('keydown.escape')
  fermer(): void {
    if (this.menuMobile) {
      this.menuMobile = false;
      this.bascule.nativeElement.focus();
    }
  }

  deconnexion(): void {
    const sortir = () => {
      this.auth.clearSession();
      this.router.navigate(['/login']);
    };
    // Même si l'API ne répond pas, la session locale est fermée
    this.auth.logout().subscribe({ next: sortir, error: sortir });
  }

  private actualiser(url: string): void {
    const cle = url.split(/[/?#]/)[1];
    this.espace = ESPACES[cle] ?? this.espace;
    this.autreEspace = undefined;
    if (this.auth.isAdmin()) {
      this.autreEspace = cle === 'rh'
        ? { nom: 'Administration', route: '/admin/dashboard' }
        : { nom: 'Ressources humaines', route: '/rh/dashboard' };
    }
    const actif = this.espace.menu.find(g => g.liens?.some(l => url.startsWith(l.route)));
    if (actif) {
      this.groupeOuvert = actif.titre;
    }
  }
}
