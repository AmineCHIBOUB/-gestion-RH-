<?php

namespace App\Http\Controllers;

use App\Models\Annonce;
use Illuminate\Http\Request;

class AnnonceController extends Controller
{
    /** Annonces visibles par l'employé connecté. */
    public function mesAnnonces()
    {
        $employe = $this->monEmploye();
        $lues = $employe->belongsToMany(Annonce::class, 'annonce_employe')->wherePivot('lue', true)->pluck('annonces.id')->all();

        return Annonce::actives()->with('createur:id,name')
            ->orderByDesc('epinglee')->orderByDesc('date_debut')->get()
            ->filter(fn (Annonce $a) => empty($a->cible_departements) || in_array($employe->department_id, $a->cible_departements))
            ->map(fn (Annonce $a) => $this->resume($a) + ['lue' => in_array($a->id, $lues)])->values();
    }

    public function lire(int $id)
    {
        $annonce = Annonce::actives()->findOrFail($id);
        $annonce->employes()->syncWithoutDetaching([$this->monEmploye()->id => ['lue' => true, 'date_lecture' => now()]]);

        return response()->noContent();
    }

    public function index()
    {
        return Annonce::with('createur:id,name')->withCount(['employes as lectures' => fn ($q) => $q->where('lue', true)])
            ->orderByDesc('id')->get()->map(fn (Annonce $a) => $this->resume($a) + [
                'statut' => $a->statut, 'lectures' => $a->lectures,
                'departement_id' => $a->cible_departements[0] ?? null,
                'date_fin' => $a->date_fin?->format('Y-m-d'),
            ]);
    }

    public function store(Request $request)
    {
        $annonce = Annonce::create($this->donnees($request) + ['cree_par' => $request->user()->id, 'date_debut' => now()]);

        return response()->json($this->resume($annonce), 201);
    }

    public function update(Request $request, int $id)
    {
        $annonce = Annonce::findOrFail($id);
        $donnees = $this->donnees($request);
        // Un brouillon prend la date du jour où il est publié
        if ($annonce->statut !== 'publiee' && $donnees['statut'] === 'publiee') {
            $donnees['date_debut'] = now();
        }
        $annonce->update($donnees);

        return $this->resume($annonce);
    }

    public function destroy(int $id)
    {
        Annonce::findOrFail($id)->delete();

        return response()->noContent();
    }

    private function donnees(Request $request): array
    {
        $d = $request->validate([
            'titre' => 'required|string|max:150',
            'contenu' => 'required|string|max:5000',
            'type_annonce' => 'required|in:generale,rh,technique,securite,evenement,formation,urgente',
            'priorite' => 'required|in:basse,normale,haute,urgente',
            'statut' => 'required|in:brouillon,publiee,archivee',
            'epinglee' => 'boolean',
            'date_fin' => 'nullable|date',
            'departement_id' => 'nullable|exists:departments,id',
        ]);
        $d['cible_departements'] = empty($d['departement_id']) ? null : [(int) $d['departement_id']];
        $d['date_fin'] = empty($d['date_fin']) ? null : \Carbon\Carbon::parse($d['date_fin'])->endOfDay();
        unset($d['departement_id']);

        return $d;
    }

    private function resume(Annonce $a): array
    {
        return [
            'id' => $a->id, 'titre' => $a->titre, 'contenu' => $a->contenu, 'type_annonce' => $a->type_annonce,
            'priorite' => $a->priorite, 'epinglee' => (bool) $a->epinglee,
            'date' => $a->date_debut->format('Y-m-d'), 'auteur' => $a->createur?->name,
        ];
    }
}
