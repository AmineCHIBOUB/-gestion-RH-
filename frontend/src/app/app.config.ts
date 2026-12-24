import { ApplicationConfig, LOCALE_ID } from '@angular/core';
import { registerLocaleData } from '@angular/common';
import localeFr from '@angular/common/locales/fr';
import { provideRouter } from '@angular/router';
import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { MAT_FORM_FIELD_DEFAULT_OPTIONS } from '@angular/material/form-field';
import { DateAdapter, MAT_DATE_LOCALE, NativeDateAdapter, provideNativeDateAdapter } from '@angular/material/core';
import { MatPaginatorIntl } from '@angular/material/paginator';
import { authInterceptor } from './core/interceptors/auth.interceptor';
import { routes } from './app.routes';

registerLocaleData(localeFr);

/** Une date tapée « 01/03/2027 » est le 1er mars, pas le 3 janvier. */
class DateFrancaise extends NativeDateAdapter {
  override parse(valeur: unknown): Date | null {
    const m = typeof valeur === 'string' && valeur.trim().match(/^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$/);
    if (!m) return valeur ? this.invalid() : null;
    const date = new Date(+m[3], +m[2] - 1, +m[1]);
    return date.getDate() === +m[1] && date.getMonth() === +m[2] - 1 ? date : this.invalid();
  }
}

function paginationFrancaise(): MatPaginatorIntl {
  const intl = new MatPaginatorIntl();
  intl.itemsPerPageLabel = 'Lignes par page';
  intl.firstPageLabel = 'Première page';
  intl.previousPageLabel = 'Page précédente';
  intl.nextPageLabel = 'Page suivante';
  intl.lastPageLabel = 'Dernière page';
  intl.getRangeLabel = (page, taille, total) =>
    total ? `${page * taille + 1} à ${Math.min((page + 1) * taille, total)} sur ${total}` : 'Aucun résultat';
  return intl;
}

export const appConfig: ApplicationConfig = {
  providers: [
    { provide: LOCALE_ID, useValue: 'fr' }, // dates et montants au format français
    provideNativeDateAdapter(),
    { provide: DateAdapter, useClass: DateFrancaise },
    { provide: MAT_DATE_LOCALE, useValue: 'fr-FR' },
    { provide: MatPaginatorIntl, useFactory: paginationFrancaise },
    { provide: MAT_FORM_FIELD_DEFAULT_OPTIONS, useValue: { appearance: 'outline', subscriptSizing: 'dynamic' } },
    provideRouter(routes),
    provideHttpClient(withInterceptors([authInterceptor]))
  ]
};
