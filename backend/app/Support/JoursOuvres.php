<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** Du lundi au vendredi, hors jours fériés de France métropolitaine. */
class JoursOuvres
{
    public static function estOuvre(CarbonInterface $jour): bool
    {
        return !$jour->isWeekend() && !in_array($jour->format('m-d'), self::feries($jour->year), true);
    }

    public static function compter(string|CarbonInterface $debut, string|CarbonInterface $fin): int
    {
        $n = 0;
        for ($jour = Carbon::parse($debut)->startOfDay(), $dernier = Carbon::parse($fin)->startOfDay(); $jour <= $dernier; $jour->addDay()) {
            $n += self::estOuvre($jour) ? 1 : 0;
        }

        return $n;
    }

    private static function feries(int $annee): array
    {
        static $connus = [];

        return $connus[$annee] ??= array_merge(
            ['01-01', '05-01', '05-08', '07-14', '08-15', '11-01', '11-11', '12-25'],
            array_map(fn ($n) => self::paques($annee)->addDays($n)->format('m-d'), [1, 39, 50]) // lundi de Pâques, Ascension, Pentecôte
        );
    }

    /** Algorithme grégorien de Meeus. */
    private static function paques(int $annee): Carbon
    {
        $a = $annee % 19;
        $b = intdiv($annee, 100);
        $c = $annee % 100;
        $h = (19 * $a + $b - intdiv($b, 4) - intdiv($b - intdiv($b + 8, 25) + 1, 3) + 15) % 30;
        $l = (32 + 2 * ($b % 4) + 2 * intdiv($c, 4) - $h - $c % 4) % 7;
        $n = $h + $l - 7 * intdiv($a + 11 * $h + 22 * $l, 451) + 114;

        return Carbon::create($annee, intdiv($n, 31), $n % 31 + 1);
    }
}
