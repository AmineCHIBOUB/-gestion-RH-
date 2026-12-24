<?php

namespace App\Http\Controllers;

use App\Models\Parametre;
use Illuminate\Http\Request;

/** Paramètres utilisés par l'application : en-tête des bulletins, solde de congés et calcul de paie. */
class SettingsController extends Controller
{
    private const REGLES = [
        'entreprise' => [
            'nom' => 'required|string|max:150', 'email' => 'nullable|email|max:150', 'telephone' => 'nullable|string|max:30',
            'adresse' => 'nullable|string|max:300', 'jours_conges' => 'required|integer|between:0,60',
        ],
        'paie' => [
            'taux_cotisations' => 'required|numeric|between:0,60', 'taux_impot' => 'required|numeric|between:0,45',
            'heures_semaine' => 'required|numeric|between:1,48', 'majoration_1' => 'required|numeric|between:0,200', 'majoration_2' => 'required|numeric|between:0,200',
        ],
    ];

    public function index()
    {
        return ['entreprise' => Parametre::lire('entreprise'), 'paie' => Parametre::lire('paie')];
    }

    public function update(Request $request, string $cle)
    {
        abort_unless(isset(self::REGLES[$cle]), 404);

        return Parametre::ecrire($cle, array_map(fn ($v) => $v ?? '', $request->validate(self::REGLES[$cle])));
    }
}
