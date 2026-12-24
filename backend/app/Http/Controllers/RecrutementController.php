<?php

namespace App\Http\Controllers;

use App\Models\Candidature;
use App\Models\OffreEmploi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RecrutementController extends Controller
{
    public function offres()
    {
        return OffreEmploi::withCount('candidatures')->orderByDesc('id')->get();
    }

    public function creerOffre(Request $request)
    {
        return response()->json(OffreEmploi::create($this->offre($request) + ['created_by' => $request->user()->id, 'date_publication' => today()]), 201);
    }

    public function modifierOffre(Request $request, int $id)
    {
        $offre = OffreEmploi::findOrFail($id);
        $d = $this->offre($request);
        if ($offre->statut === 'brouillon' && $d['statut'] === 'publiee') {
            $d['date_publication'] = today();
        }
        $offre->update($d);

        return $offre;
    }

    public function supprimerOffre(int $id)
    {
        $offre = OffreEmploi::withCount('candidatures')->findOrFail($id);
        abort_if($offre->candidatures_count > 0, 422, 'Cette offre a reçu des candidatures : fermez-la plutôt que de la supprimer.');
        $offre->delete();

        return response()->noContent();
    }

    public function candidatures(Request $request)
    {
        return Candidature::with('offreEmploi:id,titre')
            ->when($request->integer('offre'), fn ($q, $id) => $q->where('offre_emploi_id', $id))
            ->orderByDesc('date_candidature')->orderByDesc('id')->limit(500)->get();
    }

    public function creerCandidature(Request $request)
    {
        $d = $request->validate([
            'offre_emploi_id' => 'required|exists:offres_emploi,id',
            'nom_candidat' => 'required|string|max:100',
            'prenom_candidat' => 'required|string|max:100',
            'email_candidat' => 'required|email|max:255',
            'telephone_candidat' => 'nullable|string|max:20',
            'lettre_motivation' => 'nullable|string|max:5000',
            'cv' => 'nullable|file|max:5120|mimes:pdf,doc,docx',
        ]);
        abort_if(Candidature::where('offre_emploi_id', $d['offre_emploi_id'])->where('email_candidat', $d['email_candidat'])->exists(),
            422, 'Ce candidat a déjà postulé à cette offre.');
        unset($d['cv']);
        $candidature = Candidature::create($d + [
            'cv_path' => $request->file('cv')?->store('cv', 'local'), 'date_candidature' => today(), 'statut' => 'nouvelle',
        ]);

        return response()->json($candidature->load('offreEmploi:id,titre'), 201);
    }

    public function modifierCandidature(Request $request, int $id)
    {
        $candidature = Candidature::findOrFail($id);
        $candidature->update($request->validate([
            'statut' => 'sometimes|required|in:nouvelle,en_cours,acceptee,refusee',
            'notes_rh' => 'sometimes|nullable|string|max:5000',
            'date_entretien' => 'sometimes|nullable|date',
        ]));

        return $candidature->load('offreEmploi:id,titre');
    }

    public function supprimerCandidature(int $id)
    {
        $candidature = Candidature::findOrFail($id);
        if ($candidature->cv_path) {
            Storage::disk('local')->delete($candidature->cv_path);
        }
        $candidature->delete();

        return response()->noContent();
    }

    public function cv(int $id)
    {
        $c = Candidature::whereNotNull('cv_path')->findOrFail($id);
        $nom = preg_replace('/[^\p{L}\p{N} -]/u', '', "CV $c->prenom_candidat $c->nom_candidat");

        return Storage::disk('local')->download($c->cv_path, $nom . '.' . pathinfo($c->cv_path, PATHINFO_EXTENSION));
    }

    private function offre(Request $request): array
    {
        return $request->validate([
            'titre' => 'required|string|max:150',
            'description' => 'required|string|max:5000',
            'exigences' => 'nullable|string|max:5000',
            'lieu_travail' => 'required|string|max:150',
            'type_contrat' => 'required|in:CDI,CDD,Stage,Freelance',
            'salaire_min' => 'nullable|numeric|min:0|max:1000000',
            'salaire_max' => 'nullable|numeric|max:1000000|gte:salaire_min',
            'date_expiration' => 'nullable|date',
            'statut' => 'required|in:brouillon,publiee,fermee,pourvue',
        ]);
    }
}
