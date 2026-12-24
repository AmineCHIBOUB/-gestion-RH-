import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpErrorResponse } from '@angular/common/http';
import { MatSnackBar } from '@angular/material/snack-bar';
import { firstValueFrom, Observable } from 'rxjs';
import { environment } from '../../../environments/environment';

type Filtres = Record<string, string | number | null | undefined>;

/** Appels à l'API. Le jeton est ajouté par l'intercepteur, les erreurs s'affichent ici. */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private http = inject(HttpClient);
  private snack = inject(MatSnackBar);

  /** Renvoie null si l'appel échoue : le message est déjà affiché. */
  get<T>(url: string, filtres: Filtres = {}): Promise<T | null> {
    return this.attendre(this.http.get<T>(this.adresse(url), { params: this.nettoyer(filtres) }));
  }

  post<T>(url: string, corps: unknown = {}): Promise<T | null> {
    return this.attendre(this.http.post<T>(this.adresse(url), corps));
  }

  put<T>(url: string, corps: unknown = {}): Promise<T | null> {
    return this.attendre(this.http.put<T>(this.adresse(url), corps));
  }

  patch<T>(url: string, corps: unknown): Promise<T | null> {
    return this.attendre(this.http.patch<T>(this.adresse(url), corps));
  }

  async supprimer(url: string): Promise<boolean> {
    return (await this.attendre(this.http.delete(this.adresse(url), { observe: 'response' }))) !== null;
  }

  /** Envoi avec fichier : les champs vides ne sont pas transmis. */
  envoyer<T>(url: string, champs: Record<string, string | number | File | null | undefined>): Promise<T | null> {
    const corps = new FormData();
    for (const [cle, valeur] of Object.entries(champs)) {
      if (valeur !== null && valeur !== undefined && valeur !== '') corps.append(cle, valeur instanceof File ? valeur : String(valeur));
    }
    return this.post<T>(url, corps);
  }

  async telecharger(url: string, nom: string, filtres: Filtres = {}): Promise<void> {
    const blob = await this.attendre(this.http.get(this.adresse(url), { params: this.nettoyer(filtres), responseType: 'blob' }));
    if (!blob) return;
    const lien = document.createElement('a');
    lien.href = URL.createObjectURL(blob);
    lien.download = nom;
    lien.click();
    setTimeout(() => URL.revokeObjectURL(lien.href), 10_000);
  }

  info(message: string): void {
    this.snack.open(message, 'Fermer', { duration: 4000 });
  }

  private adresse(url: string): string {
    return `${environment.apiUrl}/${url}`;
  }

  private nettoyer(filtres: Filtres): Record<string, string | number> {
    return Object.fromEntries(Object.entries(filtres).filter(([, v]) => v !== null && v !== undefined && v !== '')) as Record<string, string | number>;
  }

  private async attendre<T>(appel: Observable<T>): Promise<T | null> {
    try {
      return (await firstValueFrom(appel)) ?? ({} as T); // réponse vide (204) : c'est une réussite
    } catch (erreur) {
      this.snack.open(await this.message(erreur as HttpErrorResponse), 'Fermer', { duration: 7000 });
      return null;
    }
  }

  private async message(e: HttpErrorResponse): Promise<string> {
    if (e.status === 0) return 'Le serveur ne répond pas. Vérifiez votre connexion et réessayez.';
    if (e.status === 401) return 'Votre session a expiré : reconnectez-vous.';
    if (e.status === 429) return 'Trop de demandes d’un coup : patientez une minute.';
    if (e.status >= 500) return 'Le serveur a rencontré une erreur. Réessayez dans un instant.';
    let corps = e.error;
    if (corps instanceof Blob) {
      try { corps = JSON.parse(await corps.text()); } catch { corps = null; }
    }
    const premiere = corps?.errors && (Object.values(corps.errors)[0] as string[])?.[0];
    return premiere || corps?.message || corps?.error || 'L’action n’a pas pu être faite.';
  }
}
