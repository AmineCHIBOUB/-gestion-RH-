<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Comptes de connexion. Les employés, eux, se créent avec leur fiche dans l'espace RH. */
class UserController extends Controller
{
    public function index()
    {
        return User::with('department:id,name', 'employe:id,user_id')->orderBy('name')->get()->map(fn (User $u) => [
            'id' => $u->id, 'nom' => $u->name, 'first_name' => $u->first_name ?? $u->name, 'last_name' => $u->last_name ?? '',
            'email' => $u->email, 'role' => $u->role, 'actif' => (bool) $u->is_active,
            'departement' => $u->department?->name, 'a_une_fiche' => (bool) $u->employe,
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate(['role' => 'required|in:admin,rh'] + $this->regles(), ['role.in' => 'Un employé se crée depuis l’espace RH, avec sa fiche.']);
        $motDePasse = Str::password(14, symbols: false);
        $user = User::create($d + ['name' => $this->nom($d), 'password' => Hash::make($motDePasse), 'is_active' => true]);

        return response()->json(['id' => $user->id, 'mot_de_passe_provisoire' => $motDePasse], 201);
    }

    public function update(Request $request, User $user)
    {
        $d = $request->validate(['role' => 'required|in:admin,rh,employe'] + $this->regles($user));
        abort_if($user->is($request->user()) && $d['role'] !== 'admin', 422, 'Vous ne pouvez pas retirer votre propre rôle d’administrateur.');
        abort_if($d['role'] === 'employe' && !$user->employe, 422, 'Ce compte n’a pas de fiche employé : créez-la d’abord dans l’espace RH.');

        DB::transaction(function () use ($user, $d) {
            $user->update($d + ['name' => $this->nom($d)]);
            $user->employe?->update(['email' => $user->email, 'prenom' => $d['first_name'], 'nom' => $d['last_name'] ?? $user->employe->nom]);
        });

        return response()->noContent();
    }

    public function destroy(Request $request, User $user)
    {
        $this->pasMoi($request, $user);
        abort_if($user->employe()->exists() || $user->congesApprouves()->exists() || $user->fichiersUploades()->exists(),
            409, 'Ce compte est lié à des données. Désactivez-le plutôt.');
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }

    public function basculer(Request $request, User $user)
    {
        $this->pasMoi($request, $user);
        $user->update(['is_active' => !$user->is_active]);
        if (!$user->is_active) {
            $user->tokens()->delete(); // déconnecté partout, tout de suite
        }

        return ['actif' => (bool) $user->is_active];
    }

    public function reinitialiserMotDePasse(User $user)
    {
        $motDePasse = Str::password(14, symbols: false);
        $user->update(['password' => Hash::make($motDePasse)]);
        $user->tokens()->delete();

        return ['mot_de_passe_provisoire' => $motDePasse];
    }

    private function regles(?User $user = null): array
    {
        $email = Rule::unique('users')->ignore($user?->id);

        return [
            'first_name' => 'required|string|max:100', 'last_name' => 'nullable|string|max:100',
            'email' => ['required', 'email', 'max:255', $email, Rule::unique('employes')->ignore($user?->employe?->id)],
        ];
    }

    private function nom(array $d): string
    {
        return trim($d['first_name'] . ' ' . ($d['last_name'] ?? ''));
    }

    private function pasMoi(Request $request, User $user): void
    {
        abort_if($user->is($request->user()), 422, 'Vous ne pouvez pas faire cela sur votre propre compte.');
    }
}
