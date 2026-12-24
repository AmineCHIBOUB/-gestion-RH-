<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** CSV lisible dans Excel en français : point-virgule et accents. */
class Csv
{
    public static function telecharger(string $nom, array $colonnes, iterable $lignes): StreamedResponse
    {
        return response()->streamDownload(function () use ($colonnes, $lignes) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, $colonnes, ';', '"', '');
            foreach ($lignes as $ligne) {
                fputcsv($sortie, array_map([self::class, 'cellule'], array_values($ligne)), ';', '"', '');
            }
            fclose($sortie);
        }, $nom, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Lit un CSV et renvoie des lignes indexées par les noms de colonnes. */
    public static function lire(UploadedFile $fichier, array $obligatoires): array
    {
        $contenu = preg_replace('/^\xEF\xBB\xBF/', '', $fichier->getContent());
        if (!mb_check_encoding($contenu, 'UTF-8')) {
            $contenu = mb_convert_encoding($contenu, 'UTF-8', 'Windows-1252'); // export Excel classique
        }
        $flux = fopen('php://temp', 'r+');
        fwrite($flux, $contenu);
        rewind($flux);

        $separateur = substr_count(strtok($contenu, "\n") ?: '', ';') ? ';' : ',';
        $entetes = array_map(fn ($c) => mb_strtolower(trim((string) $c)), fgetcsv($flux, 0, $separateur, '"', '') ?: []);
        if ($manquantes = array_diff($obligatoires, $entetes)) {
            throw ValidationException::withMessages(['fichier' => 'Colonnes manquantes : ' . implode(', ', $manquantes) . '.']);
        }

        $lignes = [];
        while (($valeurs = fgetcsv($flux, 0, $separateur, '"', '')) !== false) {
            if ($valeurs === [null] || trim(implode('', $valeurs)) === '') {
                continue;
            }
            if (count($lignes) >= 2000) {
                throw ValidationException::withMessages(['fichier' => 'Le fichier dépasse 2 000 lignes.']);
            }
            $valeurs = array_pad(array_slice($valeurs, 0, count($entetes)), count($entetes), '');
            $lignes[] = array_map(fn ($v) => trim((string) $v), array_combine($entetes, $valeurs));
        }

        return $lignes;
    }

    /** Une cellule qui commence comme une formule serait exécutée par Excel. */
    private static function cellule(mixed $valeur): string
    {
        if (is_int($valeur) || is_float($valeur)) {
            return str_replace('.', ',', (string) $valeur);
        }
        $valeur = (string) $valeur;

        return preg_match('/^[=+\-@\t\r]/', $valeur) ? "'" . $valeur : $valeur;
    }
}
