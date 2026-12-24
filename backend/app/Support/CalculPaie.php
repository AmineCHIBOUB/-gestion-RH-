<?php

namespace App\Support;

use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\ElementVariable;
use App\Models\Employe;
use App\Models\FeuilleTemps;
use App\Models\Parametre;
use App\Models\Pointage;
use Carbon\Carbon;

/**
 * Calcul simplifié d'un bulletin : un taux de cotisations et un taux d'impôt uniques,
 * réglés dans les paramètres. Ce n'est pas un moteur de paie certifié (pas de DSN).
 */
class CalculPaie
{
    public const JOURS_PAR_MOIS = 21.67; // 5 jours x 52 semaines / 12 mois

    /** Crée ou recalcule le brouillon du mois. Un bulletin validé n'est jamais modifié. */
    public static function calculer(Employe $employe, int $mois, int $annee): ?BulletinPaie
    {
        $bulletin = BulletinPaie::firstOrNew(['employe_id' => $employe->id, 'mois' => $mois, 'annee' => $annee]);
        if ($bulletin->exists && $bulletin->statut !== 'brouillon') {
            return null;
        }

        $debut = Carbon::create($annee, $mois, 1)->startOfDay();
        $fin = $debut->copy()->endOfMonth();
        $regles = Parametre::lire('paie');
        $salaire = (float) $employe->salaire;
        $heuresMois = $regles['heures_semaine'] * 52 / 12;

        // Heures supplémentaires des semaines validées qui se terminent dans le mois
        $taux = $heuresMois > 0 ? $salaire / $heuresMois : 0;
        $heuresSup = $montantSup = 0.0;
        $feuilles = FeuilleTemps::where('employe_id', $employe->id)->where('statut', 'validee')
            ->whereDate('date_fin', '>=', $debut)->whereDate('date_fin', '<=', $fin)->pluck('heures_supplementaires');
        foreach ($feuilles as $heures) {
            $premieres = min(8, (float) $heures);
            $suivantes = (float) $heures - $premieres;
            $heuresSup += $premieres + $suivantes;
            $montantSup += $taux * ($premieres * (1 + $regles['majoration_1'] / 100) + $suivantes * (1 + $regles['majoration_2'] / 100));
        }

        $jours = self::joursNonPayes($employe, $debut, $fin);
        $retenue = round(min($salaire, $jours * $salaire / self::JOURS_PAR_MOIS), 2);

        $elements = ElementVariable::where('employe_id', $employe->id)
            ->where('mois', $mois)->where('annee', $annee)->where('statut', 'actif')->get()->groupBy('type')
            ->map(fn ($g) => (float) $g->sum('montant'));
        $primes = round($montantSup + ($elements['prime'] ?? 0), 2);
        $bonus = $elements['bonus'] ?? 0.0;
        $brut = $salaire - $retenue + $primes + $bonus;
        $cotisations = round($brut * $regles['taux_cotisations'] / 100, 2);
        $impot = round(($brut - $cotisations) * $regles['taux_impot'] / 100, 2);
        $deductions = $elements['deduction'] ?? 0.0;
        $remboursements = $elements['remboursement'] ?? 0.0;

        $bulletin->fill([
            'salaire_base' => $salaire,
            'heures_travaillees' => round(max(0, $heuresMois - $jours * $regles['heures_semaine'] / 5) + $heuresSup, 2),
            'retenue_absence' => $retenue,
            'primes' => $primes,
            'bonus' => $bonus,
            'cotisations_sociales' => $cotisations,
            'impots' => $impot,
            'deductions' => $deductions,
            'remboursements' => $remboursements,
            'salaire_net' => round($brut - $cotisations - $impot - $deductions + $remboursements, 2),
            'statut' => 'brouillon',
            'date_generation' => now(),
        ])->save();

        return $bulletin;
    }

    /** Jours ouvrés d'absence injustifiée ou de congé sans solde, chaque jour compté une seule fois. */
    private static function joursNonPayes(Employe $employe, Carbon $debut, Carbon $fin): int
    {
        $sansSolde = $payes = [];
        $conges = Conge::where('employe_id', $employe->id)->where('statut', 'approuve')
            ->whereDate('date_debut', '<=', $fin)->whereDate('date_fin', '>=', $debut)->get();
        foreach ($conges as $conge) {
            for ($jour = $conge->date_debut->copy()->max($debut); $jour <= $conge->date_fin && $jour <= $fin; $jour = $jour->copy()->addDay()) {
                if (JoursOuvres::estOuvre($jour)) {
                    if ($conge->type_conge === 'conge_sans_solde') {
                        $sansSolde[$jour->format('Y-m-d')] = true;
                    } else {
                        $payes[$jour->format('Y-m-d')] = true;
                    }
                }
            }
        }
        $absences = Pointage::where('employe_id', $employe->id)->where('statut', 'absent')
            ->whereDate('date_pointage', '>=', $debut)->whereDate('date_pointage', '<=', $fin)
            ->pluck('date_pointage')->mapWithKeys(fn ($d) => [Carbon::parse($d)->format('Y-m-d') => true])->all();

        return count($sansSolde + array_diff_key($absences, $payes));
    }
}
