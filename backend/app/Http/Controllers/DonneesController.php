<?php

namespace App\Http\Controllers;

use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\Department;
use App\Models\Employe;
use App\Models\Pointage;
use App\Models\Post;
use App\Support\ComptesEmployes;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Import d'employés et export des données, en CSV. */
class DonneesController extends Controller
{
    private const COLONNES = ['prenom', 'nom', 'email', 'telephone', 'departement', 'poste', 'salaire', 'date_embauche', 'numero_securite_sociale'];

    public function modele()
    {
        return Csv::telecharger('modele-employes.csv', self::COLONNES, [
            ['Lina', 'Martin', 'lina.martin@exemple.fr', '0600000000', 'Informatique', 'Développeur', '2500', '2026-01-15', '299999999999999'],
        ]);
    }

    /** Avec « essai », rien n'est enregistré : l'interface montre d'abord les erreurs. */
    public function importer(Request $request)
    {
        $request->validate(['fichier' => 'required|file|max:2048|mimes:csv,txt', 'essai' => 'boolean']);
        $lignes = Csv::lire($request->file('fichier'), self::COLONNES);
        $departements = Department::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [mb_strtolower($n) => $id]);
        $postes = Post::get(['id', 'titre', 'department_id']);
        $erreurs = $valides = $vus = [];

        foreach ($lignes as $i => $l) {
            $l['department_id'] = $departements[mb_strtolower($l['departement'])] ?? null;
            $l['post_id'] = $postes->first(fn ($p) => $p->department_id === $l['department_id'] && mb_strtolower($p->titre) === mb_strtolower($l['poste']))?->id;
            $l['salaire'] = str_replace([' ', ','], ['', '.'], $l['salaire']);
            $l['email'] = mb_strtolower($l['email']);
            $v = Validator::make($l, [
                'prenom' => 'required|string|max:100', 'nom' => 'required|string|max:100',
                'email' => 'required|email|max:255|unique:users,email|unique:employes,email',
                'telephone' => 'nullable|string|max:20',
                'department_id' => 'required', 'post_id' => 'required',
                'salaire' => 'required|numeric|between:1000,200000',
                'date_embauche' => 'required|date_format:Y-m-d|before_or_equal:today',
                'numero_securite_sociale' => 'required|regex:/^\d{13,15}$/|unique:employes,numero_securite_sociale',
            ], [
                'department_id.required' => "Le département « {$l['departement']} » n'existe pas.",
                'post_id.required' => "Le poste « {$l['poste']} » n'existe pas dans ce département.",
            ]);
            $message = $v->fails() ? $v->errors()->first() : null;
            foreach (['email', 'numero_securite_sociale'] as $unique) {
                if (!$message && isset($vus[$unique][$l[$unique]])) {
                    $message = "Doublon avec la ligne {$vus[$unique][$l[$unique]]} du fichier.";
                }
                $vus[$unique][$l[$unique]] ??= $i + 2;
            }
            $message ? $erreurs[] = ['ligne' => $i + 2, 'message' => $message] : $valides[] = $l;
        }

        $comptes = [];
        if (!$request->boolean('essai')) {
            DB::transaction(function () use ($valides, &$comptes) {
                foreach ($valides as $l) {
                    [$employe, $motDePasse] = ComptesEmployes::creer($l);
                    $comptes[] = ['nom' => "$employe->prenom $employe->nom", 'email' => $employe->email, 'mot_de_passe' => $motDePasse];
                }
            });
        }

        return ['valides' => count($valides), 'erreurs' => $erreurs, 'enregistre' => !$request->boolean('essai'), 'comptes' => $comptes];
    }

    public function exporter(string $type)
    {
        $nom = fn ($e) => "$e->prenom $e->nom";

        return match ($type) {
            'employes' => Csv::telecharger('employes.csv', self::COLONNES, Employe::with('department', 'post')->orderBy('nom')->get()->map(fn ($e) => [
                $e->prenom, $e->nom, $e->email, $e->telephone, $e->department?->name, $e->post?->titre, (float) $e->salaire, $e->date_embauche->format('Y-m-d'), $e->numero_securite_sociale])),
            'conges' => Csv::telecharger('conges.csv', ['Employé', 'Type', 'Du', 'Au', 'Jours', 'Statut'], Conge::with('employe')->orderByDesc('date_debut')->get()->map(fn ($c) => [
                $nom($c->employe), $c->type_conge, $c->date_debut->format('Y-m-d'), $c->date_fin->format('Y-m-d'), (int) $c->nombre_jours, $c->statut])),
            'presences' => Csv::telecharger('presences.csv', ['email', 'date', 'entree', 'sortie', 'statut', 'heures'], Pointage::with('employe')->orderByDesc('date_pointage')->get()->map(fn ($p) => [
                $p->employe->email, $p->date_pointage->format('Y-m-d'), $p->heure_entree?->format('H:i'), $p->heure_sortie?->format('H:i'), $p->statut, (float) $p->heures_travaillees])),
            'bulletins' => Csv::telecharger('bulletins.csv', ['Employé', 'Mois', 'Année', 'Brut', 'Cotisations', 'Impôt', 'Net', 'Statut'], BulletinPaie::with('employe')->orderByDesc('annee')->orderByDesc('mois')->get()->map(fn ($b) => [
                $nom($b->employe), $b->mois, $b->annee, $b->salaire_brut, (float) $b->cotisations_sociales, (float) $b->impots, (float) $b->salaire_net, $b->statut])),
            default => abort(404),
        };
    }
}
