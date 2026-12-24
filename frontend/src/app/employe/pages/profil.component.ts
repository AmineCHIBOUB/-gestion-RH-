import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Profil { nom: string; prenom: string; email: string; telephone: string | null; adresse: string | null; date_embauche: string; department?: { name: string }; post?: { titre: string }; }

@Component({
  selector: 'app-profil',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Mon profil</h1><a class="btn" routerLink="/compte/mot-de-passe"><mat-icon>lock</mat-icon>Changer mon mot de passe</a></div>
      @if (profil(); as p) {
        <div class="colonnes">
          <section><form #f="ngForm" (ngSubmit)="f.valid && enregistrer()">
            <h2>Mes coordonnées</h2>
            <div class="form-row">
              <div class="form-group"><label for="prenom">Prénom</label><input id="prenom" name="prenom" [(ngModel)]="p.prenom" required></div>
              <div class="form-group"><label for="nom">Nom</label><input id="nom" name="nom" [(ngModel)]="p.nom" required></div>
              <div class="form-group"><label for="email">E-mail (sert aussi à se connecter)</label><input id="email" type="email" name="email" [(ngModel)]="p.email" required email></div>
              <div class="form-group"><label for="tel">Téléphone</label><input id="tel" type="tel" name="telephone" [(ngModel)]="p.telephone" maxlength="20"></div>
              <div class="form-group large"><label for="adresse">Adresse</label><textarea id="adresse" name="adresse" rows="2" [(ngModel)]="p.adresse" maxlength="500"></textarea></div>
            </div>
            <div class="form-actions"><button mat-flat-button color="primary" [disabled]="f.invalid || enCours()">Enregistrer</button></div>
          </form></section>
          <section><h2>Mon poste</h2>
            <ul class="lignes">
              <li><span>Poste</span>{{ p.post?.titre || 'Non renseigné' }}</li>
              <li><span>Département</span>{{ p.department?.name || 'Non renseigné' }}</li>
              <li><span>Arrivée</span>{{ p.date_embauche | date:'d MMMM y' }}</li>
            </ul>
            <p class="text-muted">Une erreur ici ? Seuls les RH peuvent la corriger.</p>
          </section>
        </div>
      } @else if (absent()) { <p class="no-data">Votre compte n’est lié à aucune fiche employé. Contactez les RH.</p> }
    </div>`,
  styles: `.large { flex-basis: 100% !important; } .form-actions { padding: 16px 0 8px; }`
})
export class ProfilComponent implements OnInit {
  private api = inject(ApiService);
  profil = signal<Profil | null>(null);
  absent = signal(false);
  enCours = signal(false);

  async ngOnInit(): Promise<void> {
    this.profil.set(await this.api.get<Profil>('profile'));
    this.absent.set(!this.profil());
  }

  async enregistrer(): Promise<void> {
    const { nom, prenom, email, telephone, adresse } = this.profil()!;
    this.enCours.set(true);
    if (await this.api.put('profile', { nom, prenom, email, telephone, adresse })) this.api.info('Profil enregistré.');
    this.enCours.set(false);
  }
}
