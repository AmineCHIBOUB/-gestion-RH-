import { AfterViewInit, Component, ElementRef, ViewChild, input, output } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';

/** Fenêtre de saisie. L'élément <dialog> gère seul le clavier, la touche Échap et le focus. */
@Component({
  selector: 'app-fenetre',
  imports: [MatIconModule],
  template: `
    <dialog #dialogue [attr.aria-label]="titre()" (close)="fermer.emit()" class="modal-content">
      <div class="modal-header">
        <h2>{{ titre() }}</h2>
        <button type="button" class="btn-icone" (click)="dialogue.close()" aria-label="Fermer"><mat-icon>close</mat-icon></button>
      </div>
      <ng-content />
    </dialog>`,
  styles: `
    dialog { padding: 0 0 4px; border: 0; color: var(--encre); }
    dialog::backdrop { background: rgb(18 43 51 / 0.45); }
  `
})
export class FenetreComponent implements AfterViewInit {
  titre = input.required<string>();
  fermer = output<void>();
  @ViewChild('dialogue') dialogue!: ElementRef<HTMLDialogElement>;

  ngAfterViewInit(): void {
    this.dialogue.nativeElement.showModal();
  }
}
