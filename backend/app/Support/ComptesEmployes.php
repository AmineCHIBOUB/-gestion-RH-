<?php

namespace App\Support;

use App\Models\Employe;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ComptesEmployes
{
    /**
     * Crée la fiche et le compte de connexion.
     * Le mot de passe provisoire est aléatoire et n'est renvoyé qu'une fois.
     *
     * @return array{0: Employe, 1: string}
     */
    public static function creer(array $d): array
    {
        $motDePasse = Str::password(14, symbols: false);
        $user = User::create([
            'name' => ($d['user_name'] ?? '') ?: "{$d['prenom']} {$d['nom']}",
            'first_name' => $d['prenom'], 'last_name' => $d['nom'], 'email' => $d['email'], 'phone' => $d['telephone'] ?? null,
            'password' => Hash::make($motDePasse), 'role' => 'employe',
            'department_id' => $d['department_id'], 'post_id' => $d['post_id'],
        ]);
        $employe = Employe::create([
            'user_id' => $user->id, 'nom' => $d['nom'], 'prenom' => $d['prenom'], 'email' => $d['email'],
            'telephone' => $d['telephone'] ?? null, 'adresse' => $d['adresse'] ?? null,
            'post_id' => $d['post_id'], 'department_id' => $d['department_id'], 'salaire' => $d['salaire'],
            'date_embauche' => $d['date_embauche'], 'numero_securite_sociale' => $d['numero_securite_sociale'], 'statut' => $d['statut'] ?? 'actif',
        ]);

        return [$employe, $motDePasse];
    }
}
