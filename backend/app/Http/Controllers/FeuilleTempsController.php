<?php

namespace App\Http\Controllers;

use App\Models\FeuilleTemps;
use App\Models\Notification;
use App\Models\Parametre;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Une feuille par employé et par semaine, du lundi au dimanche. */
class FeuilleTempsController extends Controller
{
    public function mesFeuilles()
    {
        return FeuilleTemps::where('employe_id', $this->monEmploye()->id)
            ->orderByDesc('date_debut')->limit(26)->get()->map(fn ($f) => $this->resume($f));
    }

    /** Feuille de la semaine qui contient $jour, vide si elle n'existe pas encore. */
    public function semaine(string $jour)
    {
        $lundi = $this->lundi($jour);
        $feuille = FeuilleTemps::with('saisiesTemps')
            ->where('employe_id', $this->monEmploye()->id)->whereDate('date_debut', $lundi)->first();

        return $this->detail($feuille, $lundi);
    }

    public function enregistrer(Request $request, string $jour)
    {
        $employe = $this->monEmploye();
        $lundi = $this->lundi($jour);
        $d = $request->validate([
            'jours' => 'required|array|size:7',
            'jours.*.heures' => 'required|numeric|min:0|max:14',
            'jours.*.tache' => 'nullable|string|max:255',
            'commentaire' => 'nullable|string|max:1000',
            'soumettre' => 'boolean',
        ]);
        $total = array_sum(array_column($d['jours'], 'heures'));
        $soumettre = $request->boolean('soumettre');
        abort_if($soumettre && $total <= 0, 422, 'Saisissez au moins une heure avant d’envoyer la feuille.');
        abort_if($soumettre && $lundi->isFuture(), 422, 'Une semaine à venir ne peut pas être envoyée.');

        $feuille = DB::transaction(function () use ($employe, $lundi, $d, $total, $soumettre) {
            $feuille = FeuilleTemps::where('employe_id', $employe->id)->whereDate('date_debut', $lundi)->lockForUpdate()->first()
                ?? new FeuilleTemps(['employe_id' => $employe->id]);
            abort_if($feuille->exists && in_array($feuille->statut, ['soumise', 'validee']), 422, 'Cette feuille est déjà envoyée : elle ne peut plus être modifiée.');

            $base = Parametre::lire('paie')['heures_semaine'];
            $feuille->fill([
                'annee' => $lundi->isoWeekYear, 'semaine' => $lundi->isoWeek,
                'date_debut' => $lundi, 'date_fin' => $lundi->copy()->addDays(6),
                'heures_totales' => $total,
                'heures_regulieres' => min($total, $base),
                'heures_supplementaires' => max(0, $total - $base),
                'commentaire' => $d['commentaire'] ?? null,
                'statut' => $soumettre ? 'soumise' : 'brouillon',
                'date_soumission' => $soumettre ? now() : null,
            ])->save();

            $feuille->saisiesTemps()->delete();
            foreach (array_values($d['jours']) as $i => $jour) {
                if ($jour['heures'] > 0 || !empty($jour['tache'])) {
                    $feuille->saisiesTemps()->create([
                        'date_travail' => $lundi->copy()->addDays($i),
                        'heures_travaillees' => $jour['heures'],
                        'tache' => $jour['tache'] ?? null,
                    ]);
                }
            }

            return $feuille;
        });

        return $this->detail($feuille->load('saisiesTemps'), $lundi);
    }

    public function index(Request $request)
    {
        $request->validate(['statut' => 'nullable|in:soumise,validee,rejetee']);

        return FeuilleTemps::with('employe:id,nom,prenom', 'saisiesTemps')
            ->where('statut', '!=', 'brouillon')
            ->when($request->input('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->orderByDesc('date_debut')->orderByDesc('id')->limit(300)->get()
            ->map(fn ($f) => $this->detail($f, $f->date_debut) + ['employe' => "{$f->employe->prenom} {$f->employe->nom}"]);
    }

    public function decider(Request $request, int $id)
    {
        $d = $request->validate(['decision' => 'required|in:validee,rejetee', 'motif' => 'required_if:decision,rejetee|nullable|string|max:500']);
        $feuille = FeuilleTemps::with('employe')->findOrFail($id);
        abort_unless($feuille->statut === 'soumise', 422, 'Cette feuille a déjà reçu une réponse.');

        $feuille->update(['statut' => $d['decision'], 'valide_par' => $request->user()->id, 'date_validation' => now()]);
        $semaine = "Semaine {$feuille->semaine}";
        Notification::envoyer(
            $feuille->employe->user_id,
            $d['decision'] === 'validee' ? 'Feuille de temps validée' : 'Feuille de temps à corriger',
            $d['decision'] === 'validee' ? "$semaine : {$feuille->heures_totales} h." : "$semaine : {$d['motif']}",
            '/employe/temps'
        );

        return $this->resume($feuille);
    }

    private function lundi(string $jour): Carbon
    {
        abort_unless((bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $jour) && strtotime($jour), 422, 'Date invalide.');

        return Carbon::parse($jour)->startOfWeek(Carbon::MONDAY)->startOfDay();
    }

    private function resume(FeuilleTemps $f): array
    {
        return [
            'id' => $f->id, 'semaine' => $f->semaine, 'annee' => $f->annee, 'statut' => $f->statut,
            'debut' => $f->date_debut->format('Y-m-d'), 'fin' => $f->date_fin->format('Y-m-d'),
            'total' => (float) $f->heures_totales, 'supplementaires' => (float) $f->heures_supplementaires,
        ];
    }

    private function detail(?FeuilleTemps $f, Carbon $lundi): array
    {
        $saisies = $f?->saisiesTemps->keyBy(fn ($s) => $s->date_travail->format('Y-m-d'));
        $entete = $f ? $this->resume($f) : [
            'id' => null, 'semaine' => $lundi->isoWeek, 'annee' => $lundi->isoWeekYear, 'statut' => 'nouvelle',
            'debut' => $lundi->format('Y-m-d'), 'fin' => $lundi->copy()->addDays(6)->format('Y-m-d'), 'total' => 0, 'supplementaires' => 0,
        ];

        return $entete + [
            'commentaire' => $f?->commentaire,
            'jours' => array_map(function (int $i) use ($lundi, $saisies) {
                $date = $lundi->copy()->addDays($i)->format('Y-m-d');
                $s = $saisies?->get($date);

                return ['date' => $date, 'heures' => (float) ($s?->heures_travaillees ?? 0), 'tache' => $s?->tache ?? ''];
            }, range(0, 6)),
        ];
    }
}
