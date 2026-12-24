<?php

namespace App\Http\Controllers;

use App\Models\Employe;
use App\Models\Pointage;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Registre des présences, alimenté par le pointage du jour ou par un import. */
class PresenceController extends Controller
{
    private const REGLES = [
        'statut' => 'required|in:present,retard,absent,conge',
        'heure_entree' => 'nullable|date_format:H:i',
        'heure_sortie' => 'nullable|date_format:H:i|after:heure_entree',
        'pause' => 'nullable|integer|min:0|max:240',
        'commentaire' => 'nullable|string|max:500',
    ];

    /** Feuille d'un jour : tous les employés actifs, pointés ou non. */
    public function jour(string $jour)
    {
        $date = $this->date($jour) ?? abort(422, 'Date invalide.');
        $pointages = Pointage::whereDate('date_pointage', $date)->get()->keyBy('employe_id');

        return Employe::with('department:id,name')->where('statut', 'actif')->whereDate('date_embauche', '<=', $date)->orderBy('nom')->get()
            ->map(function (Employe $e) use ($pointages) {
                $p = $pointages->get($e->id);

                return [
                    'employe_id' => $e->id, 'employe' => "$e->prenom $e->nom", 'departement' => $e->department?->name,
                    'statut' => $p?->statut, 'heure_entree' => $p?->heure_entree?->format('H:i'), 'heure_sortie' => $p?->heure_sortie?->format('H:i'),
                    'pause' => $p ? $this->pause($p) : 60, 'commentaire' => $p?->commentaire,
                ];
            });
    }

    public function enregistrerJour(Request $request, string $jour)
    {
        $date = $this->date($jour) ?? abort(422, 'Date invalide.');
        abort_if($date > now('Europe/Paris')->format('Y-m-d'), 422, 'Impossible de pointer un jour à venir.');
        $regles = ['lignes' => 'required|array|max:1000', 'lignes.*.employe_id' => 'required|distinct|exists:employes,id'];
        foreach (self::REGLES as $champ => $regle) {
            $regles["lignes.*.$champ"] = str_replace('after:heure_entree', 'after:lignes.*.heure_entree', $regle);
        }
        $d = $request->validate($regles);
        DB::transaction(fn () => array_map(fn ($l) => $this->poser($l, $date), $d['lignes']));

        return $this->jour($date);
    }

    public function index(Request $request)
    {
        $page = $this->filtrer($request)->paginate(25);

        return ['lignes' => $page->getCollection()->map(fn ($p) => $this->ligne($p)), 'total' => $page->total(), 'pages' => $page->lastPage()];
    }

    public function export(Request $request)
    {
        return Csv::telecharger('presences.csv',
            ['Employé', 'Date', 'Statut', 'Entrée', 'Sortie', 'Heures', 'Commentaire'],
            $this->filtrer($request)->limit(20000)->get()->map(function ($p) {
                $l = $this->ligne($p);

                return [$l['employe'], $l['date'], $l['statut'], $l['heure_entree'], $l['heure_sortie'], $l['heures'], $l['commentaire']];
            }));
    }

    public function store(Request $request)
    {
        $d = $request->validate(self::REGLES + ['employe_id' => 'required|exists:employes,id', 'date' => 'required|date|before_or_equal:today']);
        abort_if(Pointage::where('employe_id', $d['employe_id'])->whereDate('date_pointage', $d['date'])->exists(), 422, 'Une présence existe déjà pour cet employé ce jour-là.');

        return response()->json($this->ligne(Pointage::create($this->colonnes($d, $d['date']) + ['employe_id' => $d['employe_id']])->load('employe')), 201);
    }

    public function update(Request $request, int $id)
    {
        $pointage = Pointage::with('employe')->findOrFail($id);
        $pointage->update($this->colonnes($request->validate(self::REGLES), $pointage->date_pointage->format('Y-m-d')));

        return $this->ligne($pointage);
    }

    public function destroy(int $id)
    {
        Pointage::findOrFail($id)->delete();

        return response()->noContent();
    }

    /** Colonnes : email;date;entree;sortie. Facultatives : pause, statut, commentaire. */
    public function importer(Request $request)
    {
        $request->validate(['fichier' => 'required|file|max:2048|mimes:csv,txt', 'essai' => 'boolean']);
        $lignes = Csv::lire($request->file('fichier'), ['email', 'date', 'entree', 'sortie']);
        $employes = Employe::pluck('id', 'email')->mapWithKeys(fn ($id, $email) => [mb_strtolower($email) => $id]);
        $erreurs = [];
        $valides = [];

        foreach ($lignes as $i => $l) {
            $donnees = [
                'employe_id' => $employes[mb_strtolower($l['email'])] ?? null,
                'date' => $this->date($l['date']),
                'heure_entree' => $this->heure($l['entree']), 'heure_sortie' => $this->heure($l['sortie']),
                'pause' => ($l['pause'] ?? '') === '' ? 0 : $l['pause'],
                'statut' => ($l['statut'] ?? '') === '' ? 'present' : mb_strtolower($l['statut']),
                'commentaire' => $l['commentaire'] ?? null,
            ];
            $v = Validator::make($donnees, self::REGLES + ['employe_id' => 'required', 'date' => 'required|date|before_or_equal:today'], [
                'employe_id.required' => "Aucun employé avec l'e-mail {$l['email']}.", 'date.required' => "Date « {$l['date']} » illisible.",
            ]);
            if ($v->fails()) {
                $erreurs[] = ['ligne' => $i + 2, 'message' => $v->errors()->first()];
            } else {
                $valides[] = $donnees;
            }
        }

        if (!$request->boolean('essai')) {
            // Un jour déjà pointé est remplacé : réimporter le même fichier ne crée pas de doublon
            DB::transaction(fn () => array_map(fn ($d) => $this->poser($d, $d['date']), $valides));
        }

        return ['valides' => count($valides), 'erreurs' => $erreurs, 'enregistre' => !$request->boolean('essai')];
    }

    private function poser(array $d, string $date): void
    {
        $colonnes = $this->colonnes($d, $date);
        $existant = Pointage::where('employe_id', $d['employe_id'])->whereDate('date_pointage', $date)->first();
        $existant ? $existant->update($colonnes) : Pointage::create($colonnes + ['employe_id' => $d['employe_id']]);
    }

    /** La pause n'est pas stockée : elle se déduit des heures travaillées. */
    private function pause(Pointage $p): int
    {
        return $p->heure_entree && $p->heure_sortie
            ? max(0, (int) round($p->heure_entree->diffInMinutes($p->heure_sortie) - $p->heures_travaillees * 60)) : 0;
    }

    private function filtrer(Request $request)
    {
        $d = $request->validate([
            'debut' => 'nullable|date', 'fin' => 'nullable|date',
            'employe_id' => 'nullable|integer', 'statut' => 'nullable|in:present,retard,absent,conge',
        ]);

        return Pointage::with('employe:id,nom,prenom')
            ->when($d['debut'] ?? null, fn ($q, $v) => $q->whereDate('date_pointage', '>=', $v))
            ->when($d['fin'] ?? null, fn ($q, $v) => $q->whereDate('date_pointage', '<=', $v))
            ->when($d['employe_id'] ?? null, fn ($q, $v) => $q->where('employe_id', $v))
            ->when($d['statut'] ?? null, fn ($q, $v) => $q->where('statut', $v))
            ->orderByDesc('date_pointage')->orderBy('employe_id');
    }

    private function colonnes(array $d, string $date): array
    {
        $travaille = in_array($d['statut'], ['present', 'retard']);
        $entree = $travaille && !empty($d['heure_entree']) ? Carbon::parse("$date {$d['heure_entree']}") : null;
        $sortie = $travaille && !empty($d['heure_sortie']) ? Carbon::parse("$date {$d['heure_sortie']}") : null;

        return [
            'date_pointage' => $date, 'statut' => $d['statut'], 'heure_entree' => $entree, 'heure_sortie' => $sortie,
            'heures_travaillees' => $entree && $sortie ? max(0, round(($entree->diffInMinutes($sortie) - ($d['pause'] ?? 0)) / 60, 2)) : null,
            'commentaire' => $d['commentaire'] ?? null,
        ];
    }

    private function ligne(Pointage $p): array
    {
        return [
            'id' => $p->id, 'employe_id' => $p->employe_id, 'employe' => $p->employe ? "{$p->employe->prenom} {$p->employe->nom}" : '',
            'date' => $p->date_pointage->format('Y-m-d'), 'statut' => $p->statut,
            'heure_entree' => $p->heure_entree?->format('H:i'), 'heure_sortie' => $p->heure_sortie?->format('H:i'), 'pause' => $this->pause($p),
            'heures' => $p->heures_travaillees === null ? null : (float) $p->heures_travaillees, 'commentaire' => $p->commentaire,
        ];
    }

    private function date(string $v): ?string
    {
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $d = \DateTime::createFromFormat("!$format", $v);
            if ($d && $d->format($format) === $v) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }

    private function heure(string $v): ?string
    {
        return $v === '' ? null : (preg_match('/^(\d{1,2})[:h](\d{2})/', $v, $m) ? sprintf('%02d:%02d', $m[1], $m[2]) : $v);
    }
}
