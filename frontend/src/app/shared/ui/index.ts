import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterModule } from '@angular/router';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { FenetreComponent } from './fenetre.component';
import { LibellePipe } from './libelles';

export * from './libelles';
export { ApiService } from '../../core/services/api.service';

/** Ce que presque toutes les pages utilisent. */
export const UI = [CommonModule, FormsModule, RouterModule, MatButtonModule, MatIconModule, FenetreComponent, LibellePipe] as const;
