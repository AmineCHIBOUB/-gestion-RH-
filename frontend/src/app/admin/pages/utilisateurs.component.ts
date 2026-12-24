import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

interface Compte { id: number; nom: string; first_name: string; last_name: string; email: string; role: string; actif: boolean; departement: string | null; a_une_fiche: boolean; }

@Component({
  selector: 'app-utilisateurs',
  imports: [UI],
  template: `
    <div>
      <div class="header"><div><h1>Utilisateurs</h1><p>Un employé se crée avec sa fiche, dans <a routerLink="/rh/employes/nouveau">l’espace RH</a>.</p></div>
        <button mat-flat-button color="primary" (click)="edition.set({ role: 'rh', first_name: '', last_name: '', email: '' })"><mat-icon>person_add</mat-icon>Nouveau compte RH ou admin</button></div>
      @if (secret(); as s) {
        <div class="info-card" role="status"><p>Mot de passe provisoire de <strong>{{ s.nom }}</strong> : <code>{{ s.mdp }}</code></p><p class="text-muted">Il ne sera plus affiché : transmettez-le maintenant.</p><button class="btn btn-sm" (click)="secret.set(null)">C’est noté</button></div>
      }
      <div class="filters-section"><div class="filters-row">
        <div class="filter-group"><label for="r">Rechercher</label><input id="r" type="search" placeholder="Nom ou e-mail" [ngModel]="texte()" (ngModelChange)="texte.set($event)"></div>
        <div class="filter-group"><label for="ro">Rôle</label><select id="ro" [ngModel]="role()" (ngModelChange)="role.set($event)"><option value="">Tous</option>@for (r of roles | keyvalue; track r.key) { <option [value]="r.key">{{ r.value }}</option> }</select></div>
      </div></div>
      <div class="table-container">
        <table>
          <thead><tr><th>Utilisateur</th><th>Rôle</th><th>Département</th><th>État</th><th></th></tr></thead>
          <tbody>@for (u of visibles(); track u.id) {
            <tr><td><strong>{{ u.nom }}</strong><br><small class="text-muted">{{ u.email }}</small></td><td>{{ roles[u.role] }}</td><td>{{ u.departement }}</td>
              <td><span class="status-badge {{ u.actif ? 'statut-actif' : 'statut-suspendu' }}">{{ u.actif ? 'Actif' : 'Désactivé' }}</span></td>
              <td class="fin">
                <button class="btn-icone" (click)="modifier(u)" title="Modifier" [attr.aria-label]="'Modifier ' + u.nom"><mat-icon>edit</mat-icon></button>
                <button class="btn-icone" (click)="motDePasse(u)" title="Nouveau mot de passe" [attr.aria-label]="'Nouveau mot de passe pour ' + u.nom"><mat-icon>key</mat-icon></button>
                <button class="btn-icone" (click)="basculer(u)" [title]="u.actif ? 'Désactiver' : 'Réactiver'" [attr.aria-label]="(u.actif ? 'Désactiver ' : 'Réactiver ') + u.nom"><mat-icon>{{ u.actif ? 'block' : 'check_circle' }}</mat-icon></button>
                @if (!u.a_une_fiche) { <button class="btn-icone" (click)="supprimer(u)" title="Supprimer" [attr.aria-label]="'Supprimer ' + u.nom"><mat-icon>delete</mat-icon></button> }
              </td></tr>
          }</tbody>
        </table>
        @if (charge() && !visibles().length) { <p class="no-data">Aucun compte ne correspond.</p> }
      </div>
      @if (edition(); as e) {
        <app-fenetre [titre]="e.id ? 'Modifier le compte' : 'Nouveau compte'" (fermer)="edition.set(null)">
          <form #f="ngForm" (ngSubmit)="f.valid && enregistrer()">
            <div class="modal-body form-row">
              <div class="form-group"><label for="p">Prénom</label><input id="p" name="prenom" [(ngModel)]="e.first_name" required maxlength="100"></div>
              <div class="form-group"><label for="n">Nom</label><input id="n" name="nom" [(ngModel)]="e.last_name" maxlength="100"></div>
              <div class="form-group"><label for="m">E-mail</label><input id="m" type="email" name="email" [(ngModel)]="e.email" required email></div>
              <div class="form-group"><label for="o">Rôle</label><select id="o" name="role" [(ngModel)]="e.role" required><option value="admin">Administrateur</option><option value="rh">Ressources humaines</option>@if (e.a_une_fiche) { <option value="employe">Employé</option> }</select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn" (click)="edition.set(null)">Annuler</button><button mat-flat-button color="primary" [disabled]="f.invalid">{{ e.id ? 'Enregistrer' : 'Créer le compte' }}</button></div>
          </form>
        </app-fenetre>
      }
    </div>`,
  styles: `.info-card { display: grid; gap: 8px; justify-items: start; } code { padding: 4px 10px; border-radius: 6px; background: var(--brume); font-size: 1.05rem; user-select: all; }`
})
export class UtilisateursComponent implements OnInit {
  private api = inject(ApiService);
  roles: Record<string, string> = { admin: 'Administrateur', rh: 'Ressources humaines', employe: 'Employé' };
  comptes = signal<Compte[]>([]);
  charge = signal(false);
  texte = signal('');
  role = signal('');
  edition = signal<Partial<Compte> | null>(null);
  secret = signal<{ nom: string; mdp: string } | null>(null);
  visibles = computed(() => this.comptes().filter(u => `${u.nom} ${u.email}`.toLowerCase().includes(this.texte().trim().toLowerCase()) && (!this.role() || u.role === this.role())));

  ngOnInit(): void { this.charger(); }

  async charger(): Promise<void> { this.comptes.set(await this.api.get<Compte[]>('admin/users') ?? []); this.charge.set(true); }

  modifier(u: Compte): void { this.edition.set({ ...u }); }

  async enregistrer(): Promise<void> {
    const e = this.edition()!;
    const corps = { first_name: e.first_name, last_name: e.last_name || null, email: e.email, role: e.role };
    const r = await (e.id ? this.api.put(`admin/users/${e.id}`, corps) : this.api.post<{ mot_de_passe_provisoire: string }>('admin/users', corps));
    if (!r) return;
    if (!e.id) this.secret.set({ nom: `${e.first_name} ${e.last_name}`, mdp: (r as { mot_de_passe_provisoire: string }).mot_de_passe_provisoire });
    else this.api.info('Compte enregistré.');
    this.edition.set(null);
    this.charger();
  }

  async motDePasse(u: Compte): Promise<void> {
    if (!confirm(`Créer un nouveau mot de passe pour ${u.nom} ? L’ancien ne marchera plus.`)) return;
    const r = await this.api.patch<{ mot_de_passe_provisoire: string }>(`admin/users/${u.id}/reset-password`, {});
    if (r) this.secret.set({ nom: u.nom, mdp: r.mot_de_passe_provisoire });
  }

  async basculer(u: Compte): Promise<void> {
    if (u.actif && !confirm(`Désactiver ${u.nom} ? Il ou elle sera déconnecté(e) tout de suite.`)) return;
    if (await this.api.patch(`admin/users/${u.id}/toggle-status`, {})) this.charger();
  }

  async supprimer(u: Compte): Promise<void> {
    if (confirm(`Supprimer définitivement le compte de ${u.nom} ?`) && await this.api.supprimer(`admin/users/${u.id}`)) this.charger();
  }
}
