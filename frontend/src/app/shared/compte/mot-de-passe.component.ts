import { Component, inject } from '@angular/core';
import { UI, ApiService } from '../ui';

@Component({
  selector: 'app-mot-de-passe',
  imports: [UI],
  template: `
    <div>
      <div class="header"><h1>Changer mon mot de passe</h1></div>
      <form #f="ngForm" class="form-section" (ngSubmit)="f.valid && enregistrer(f)">
        <div class="form-group"><label for="actuel">Mot de passe actuel</label><input id="actuel" type="password" name="actuel" [(ngModel)]="actuel" required autocomplete="current-password"></div>
        <div class="form-group"><label for="nouveau">Nouveau mot de passe</label><input id="nouveau" type="password" name="nouveau" [(ngModel)]="nouveau" required minlength="8" autocomplete="new-password"><small class="text-muted">8 caractères minimum, avec une majuscule, une minuscule, un chiffre et un caractère spécial.</small></div>
        <div class="form-group"><label for="confirmation">Le même, une seconde fois</label><input id="confirmation" type="password" name="confirmation" [(ngModel)]="confirmation" required autocomplete="new-password"></div>
        <button mat-flat-button color="primary" [disabled]="f.invalid">Changer le mot de passe</button>
      </form>
    </div>`,
  styles: `form { display: grid; gap: 16px; justify-items: start; max-width: 460px; } .form-group { width: 100%; }`
})
export class MotDePasseComponent {
  private api = inject(ApiService);
  actuel = '';
  nouveau = '';
  confirmation = '';

  async enregistrer(formulaire: { resetForm(): void }): Promise<void> {
    if (this.nouveau !== this.confirmation) return this.api.info('Les deux nouveaux mots de passe sont différents.');
    if (await this.api.put('auth/change-password', { current_password: this.actuel, new_password: this.nouveau, new_password_confirmation: this.confirmation })) {
      formulaire.resetForm();
      this.api.info('Mot de passe changé. Vos autres appareils sont déconnectés.');
    }
  }
}
