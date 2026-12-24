<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Fiche de l'employé connecté, ou erreur claire si le compte n'en a pas. */
    protected function monEmploye(): \App\Models\Employe
    {
        return auth()->user()->employe
            ?? abort(404, "Votre compte n'est lié à aucune fiche employé. Contactez les RH.");
    }
}
