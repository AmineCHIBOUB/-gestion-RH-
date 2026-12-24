<?php

namespace App\Http\Controllers;

use App\Models\User;

/** Les trois rôles sont fixés dans le code : l'écran les explique, il ne les modifie pas. */
class RoleController extends Controller
{
    public function index()
    {
        $comptes = User::selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');
        $roles = [
            ['admin', 'Administrateur', ['Tout ce que peuvent faire les RH', 'Gérer les comptes et les rôles', 'Consulter les journaux', 'Régler les paramètres', 'Importer et exporter les données']],
            ['rh', 'Ressources humaines', ['Gérer les employés', 'Valider les congés et les feuilles de temps', 'Préparer et valider la paie', 'Gérer le recrutement', 'Publier annonces et documents', 'Consulter les rapports RH']],
            ['employe', 'Employé', ['Demander un congé', 'Remplir ses feuilles de temps', 'Télécharger ses bulletins et ses documents', 'Lire les annonces', 'Modifier son profil']],
        ];

        return array_map(fn ($r) => ['nom' => $r[0], 'titre' => $r[1], 'droits' => $r[2], 'comptes' => (int) ($comptes[$r[0]] ?? 0)], $roles);
    }
}
