import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { UI, ApiService, jourLocal } from '../../shared/ui';
import { Employe } from './employe';

@Component({
  selector: 'app-formulaire-employe',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>{{ id ? 'Modifier un employé' : 'Nouvel employé' }}</h1></div>
      @if (motDePasse(); as m) {
        <div class="info-card" role="status"><h2>Compte créé pour {{ employe()?.prenom }}</h2>
          <p>Mot de passe provisoire : <code>{{ m }}</code></p>
          <p>Il ne sera plus affiché. Transmettez-le à {{ employe()?.prenom }}, qui pourra le changer depuis son profil.</p>
          <div class="actions"><button class="btn" (click)="copier(m)"><mat-icon>content_copy</mat-icon>Copier</button><a mat-flat-button color="primary" routerLink="/rh/employes">Terminer</a></div></div>
      } @else {
        @if (employe(); as e) {
          <form #f="ngForm" class="form-section" (ngSubmit)="f.valid && enregistrer()">
            <h2>Identité</h2>
            <div class="form-row">
              <div class="form-group"><label for="prenom">Prénom</label><input id="prenom" name="prenom" [(ngModel)]="e.prenom" required></div>
              <div class="form-group"><label for="nom">Nom</label><input id="nom" name="nom" [(ngModel)]="e.nom" required></div>
              <div class="form-group"><label for="email">E-mail (sert à se connecter)</label><input id="email" type="email" name="email" [(ngModel)]="e.email" required email></div>
              <div class="form-group"><label for="tel">Téléphone</label><input id="tel" type="tel" name="telephone" [(ngModel)]="e.telephone" maxlength="20"></div>
              <div class="form-group"><label for="adresse">Adresse</label><input id="adresse" name="adresse" [(ngModel)]="e.adresse" maxlength="500"></div>
              <div class="form-group"><label for="nss">Numéro de sécurité sociale</label><input id="nss" name="nss" inputmode="numeric" [(ngModel)]="e.numero_securite_sociale" required [pattern]="demo ? '.*' : '[0-9]{13,15}'"><small class="text-muted">13 à 15 chiffres, sans espace.</small></div>
            </div>
            <h2>Contrat</h2>
            <div class="form-row">
              <div class="form-group"><label for="dep">Département</label><select id="dep" name="departement" [ngModel]="e.department_id" (ngModelChange)="changerDepartement($event)" required>@for (d of departements(); track d.id) { <option [ngValue]="d.id">{{ d.name }}</option> }</select></div>
              <div class="form-group"><label for="poste">Poste</label><select id="poste" name="poste" [(ngModel)]="e.post_id" required [disabled]="!e.department_id">@for (p of postes(); track p.id) { <option [ngValue]="p.id">{{ p.titre }}</option> }</select>@if (e.department_id && !postes().length) { <small class="text-muted">Aucun poste dans ce département. Un administrateur peut en créer.</small> }</div>
              <div class="form-group"><label for="salaire">Salaire mensuel brut (€)</label><input id="salaire" type="number" name="salaire" min="1000" step="0.01" [(ngModel)]="e.salaire" required></div>
              <div class="form-group"><label for="embauche">Date d’embauche</label><input id="embauche" type="date" name="embauche" [max]="aujourdhui" [(ngModel)]="e.date_embauche" required></div>
              <div class="form-group"><label for="statut">Statut</label><select id="statut" name="statut" [(ngModel)]="e.statut" required><option value="actif">Actif</option><option value="inactif">Inactif</option><option value="suspendu">Suspendu</option></select></div>
            </div>
            <div class="form-actions"><a class="btn" [routerLink]="id ? ['/rh/employes', id] : '/rh/employes'">Annuler</a><button mat-flat-button color="primary" [disabled]="f.invalid || enCours()">{{ id ? 'Enregistrer' : 'Créer l’employé' }}</button></div>
          </form>
        }
      }
    </div>`,
  styles: `h2 { margin: 8px 0 12px; } h2:not(:first-child) { margin-top: 28px; } .form-actions { margin-top: 20px; } .info-card { display: grid; gap: 12px; } code { padding: 4px 10px; border-radius: 6px; background: var(--brume); font-size: 1.1rem; user-select: all; }`
})
export class FormulaireEmployeComponent implements OnInit {
  private api = inject(ApiService);
  private router = inject(Router);
  id = Number(inject(ActivatedRoute).snapshot.paramMap.get('id')) || 0;
  aujourdhui = jourLocal();
  employe = signal<Partial<Employe> | null>(null);
  departements = signal<{ id: number; name: string }[]>([]);
  tousPostes = signal<{ id: number; titre: string; department_id: number }[]>([]);
  postes = computed(() => this.tousPostes().filter(p => p.department_id === this.employe()?.department_id));
  motDePasse = signal('');
  enCours = signal(false);
  demo = false;
  private numeroInitial = '';

  async ngOnInit(): Promise<void> {
    const [d, p, e] = await Promise.all([
      this.api.get<[]>('admin/departments'), this.api.get<{ data: [] }>('admin/posts'),
      this.id ? this.api.get<Employe>(`admin/employes/${this.id}`) : { statut: 'actif' } as Partial<Employe>
    ]);
    this.departements.set(d ?? []);
    this.tousPostes.set(p?.data ?? []);
    if (!e) return;
    this.numeroInitial = e.numero_securite_sociale ?? '';
    this.demo = this.numeroInitial.startsWith('DEMO');
    this.employe.set({ ...e, date_embauche: e.date_embauche?.slice(0, 10) });
  }

  changerDepartement(id: number): void { this.employe.update(e => ({ ...e, department_id: id, post_id: null })); }

  async enregistrer(): Promise<void> {
    const { department, post, ...e } = this.employe()!;
    // Un numéro inchangé n'est pas renvoyé : les fiches de démonstration n'ont pas de vrai numéro
    if (this.id && e.numero_securite_sociale === this.numeroInitial) delete e.numero_securite_sociale;
    this.enCours.set(true);
    const r = this.id ? await this.api.put(`admin/employes/${this.id}`, e) : await this.api.post<{ mot_de_passe_provisoire: string }>('admin/employes', e);
    this.enCours.set(false);
    if (!r) return;
    if (this.id) { this.api.info('Fiche enregistrée.'); this.router.navigate(['/rh/employes', this.id]); }
    else this.motDePasse.set((r as { mot_de_passe_provisoire: string }).mot_de_passe_provisoire);
  }

  async copier(m: string): Promise<void> { await navigator.clipboard.writeText(m); this.api.info('Mot de passe copié.'); }
}
