<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeRequest;
use App\Http\Requests\UpdateEmployeRequest;
use App\Models\BulletinPaie;
use App\Models\Employe;
use App\Support\ComptesEmployes;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeController extends Controller
{
    private const RELATIONS = ['user:id,name,email,role,is_active', 'department:id,name', 'post:id,titre'];

    public function index()
    {
        return ['data' => Employe::with(self::RELATIONS)->orderBy('nom')->orderBy('prenom')->get()];
    }

    public function show(int $id)
    {
        return Employe::with(self::RELATIONS)->findOrFail($id);
    }

    public function store(StoreEmployeRequest $request)
    {
        [$employe, $motDePasse] = DB::transaction(fn () => ComptesEmployes::creer($request->validated()));

        return response()->json(['message' => 'Employé créé avec succès', 'employe' => $employe->load(self::RELATIONS), 'mot_de_passe_provisoire' => $motDePasse], 201);
    }

    public function update(UpdateEmployeRequest $request, int $id)
    {
        $employe = Employe::with('user')->findOrFail($id);
        $d = $request->validated();
        DB::transaction(function () use ($employe, $d) {
            $employe->update($d);
            // Le compte de connexion suit la fiche
            $employe->user?->update([
                'name' => ($d['user_name'] ?? '') ?: "$employe->prenom $employe->nom", 'first_name' => $employe->prenom, 'last_name' => $employe->nom,
                'email' => $employe->email, 'department_id' => $employe->department_id, 'post_id' => $employe->post_id,
            ]);
        });

        return ['message' => 'Employé mis à jour avec succès', 'employe' => $employe->fresh(self::RELATIONS)];
    }

    public function destroy(int $id)
    {
        $employe = Employe::with('user')->findOrFail($id);
        abort_if(BulletinPaie::where('employe_id', $id)->where('statut', '!=', 'brouillon')->exists(),
            422, 'Cet employé a des bulletins de paie à conserver. Passez-le en « inactif » plutôt que de le supprimer.');
        abort_if($employe->user && $employe->user->role !== 'employe', 422, 'Ce compte est administrateur ou RH : il se gère dans les utilisateurs.');
        DB::transaction(function () use ($employe) {
            $user = $employe->user;
            $employe->delete();
            $user?->tokens()->delete();
            $user?->delete();
        });

        return response()->json(['message' => 'Employé supprimé avec succès']);
    }

    public function export()
    {
        return Csv::telecharger('employes.csv', ['Nom', 'Prénom', 'E-mail', 'Téléphone', 'Département', 'Poste', 'Embauche', 'Statut'],
            Employe::with('department', 'post')->orderBy('nom')->get()->map(fn ($e) => [
                $e->nom, $e->prenom, $e->email, $e->telephone, $e->department?->name, $e->post?->titre, $e->date_embauche->format('d/m/Y'), $e->statut,
            ]));
    }

    public function myProfile()
    {
        return $this->monEmploye()->load(self::RELATIONS);
    }

    public function updateProfile(Request $request)
    {
        $employe = $this->monEmploye();
        $d = $request->validate([
            'nom' => 'sometimes|required|string|max:255',
            'prenom' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('employes')->ignore($employe->id), Rule::unique('users')->ignore($employe->user_id)],
            'telephone' => 'sometimes|nullable|string|max:20',
            'adresse' => 'sometimes|nullable|string|max:500',
        ]);
        DB::transaction(function () use ($employe, $d) {
            $employe->update($d);
            $employe->user->update(['email' => $employe->email, 'first_name' => $employe->prenom, 'last_name' => $employe->nom]);
        });

        return ['data' => $employe->load(self::RELATIONS), 'status' => 'success', 'message' => 'Profil mis à jour avec succès'];
    }
}
