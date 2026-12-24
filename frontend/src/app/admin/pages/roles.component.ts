import { Component, OnInit, inject, signal } from '@angular/core';
import { UI, ApiService } from '../../shared/ui';

@Component({
  selector: 'app-roles',
  imports: [UI],
  template: `
    <div>
      <div class="header"><div><h1>Rôles</h1><p>Le rôle d’une personne se choisit dans sa fiche utilisateur.</p></div></div>
      <div class="roles">@for (r of roles(); track r.nom) {
        <section class="info-card"><h2>{{ r.titre }}</h2><a routerLink="/admin/users">{{ r.comptes }} {{ r.comptes > 1 ? 'comptes' : 'compte' }}</a><ul>@for (d of r.droits; track d) { <li>{{ d }}</li> }</ul></section>
      }</div>
    </div>`,
  styles: `.roles { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; } ul { margin: 12px 0 0; padding-left: 18px; } li { padding: 4px 0; }`
})
export class RolesComponent implements OnInit {
  private api = inject(ApiService);
  roles = signal<{ nom: string; titre: string; droits: string[]; comptes: number }[]>([]);
  async ngOnInit(): Promise<void> { this.roles.set(await this.api.get<[]>('admin/roles') ?? []); }
}
