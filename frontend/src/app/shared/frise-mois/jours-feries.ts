/** Clé locale AAAA-MM-JJ (toISOString décalerait d'un jour selon le fuseau). */
export const cleJour = (d: Date): string =>
  `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

/** Dimanche de Pâques (algorithme grégorien de Meeus). */
function paques(annee: number): Date {
  const a = annee % 19, b = Math.floor(annee / 100), c = annee % 100;
  const d = Math.floor(b / 4), e = b % 4, f = Math.floor((b + 8) / 25);
  const g = Math.floor((b - f + 1) / 3), h = (19 * a + b - d - g + 15) % 30;
  const i = Math.floor(c / 4), k = c % 4, l = (32 + 2 * e + 2 * i - h - k) % 7;
  const m = Math.floor((a + 11 * h + 22 * l) / 451);
  const n = h + l - 7 * m + 114;
  return new Date(annee, Math.floor(n / 31) - 1, (n % 31) + 1);
}

/** Les onze jours fériés de France métropolitaine (hors Alsace-Moselle). */
export function joursFeries(annee: number): Map<string, string> {
  const p = paques(annee);
  const apres = (jours: number) => new Date(annee, p.getMonth(), p.getDate() + jours);
  return new Map([
    [new Date(annee, 0, 1), 'Jour de l’an'],
    [apres(1), 'Lundi de Pâques'],
    [new Date(annee, 4, 1), 'Fête du Travail'],
    [new Date(annee, 4, 8), 'Victoire 1945'],
    [apres(39), 'Ascension'],
    [apres(50), 'Lundi de Pentecôte'],
    [new Date(annee, 6, 14), 'Fête nationale'],
    [new Date(annee, 7, 15), 'Assomption'],
    [new Date(annee, 10, 1), 'Toussaint'],
    [new Date(annee, 10, 11), 'Armistice 1918'],
    [new Date(annee, 11, 25), 'Noël'],
  ].map(([d, nom]) => [cleJour(d as Date), nom as string]));
}
