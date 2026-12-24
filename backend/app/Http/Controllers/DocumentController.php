<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Employe;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Les fichiers sont sur le disque privé : ils ne sortent que par cette API. */
class DocumentController extends Controller
{
    public const CATEGORIES = ['contrat', 'reglement', 'formation', 'formulaire', 'note', 'autre'];

    public function mesDocuments()
    {
        $employe = $this->monEmploye();
        $lus = $employe->belongsToMany(Document::class, 'document_employe')->wherePivot('lu', true)->pluck('documents.id')->all();

        return Document::visiblesPar($employe)->orderByDesc('id')->get()
            ->map(fn (Document $d) => $this->resume($d) + ['personnel' => (bool) $d->employe_id, 'lu' => in_array($d->id, $lus)]);
    }

    public function telecharger(Request $request, int $id)
    {
        $user = $request->user();
        if (in_array($user->role, ['admin', 'rh'])) {
            $document = Document::findOrFail($id);
        } else {
            $employe = $this->monEmploye();
            $document = Document::visiblesPar($employe)->findOrFail($id);
            $document->lecteurs()->syncWithoutDetaching([$employe->id => ['lu' => true, 'date_lecture' => now()]]);
        }

        return Storage::disk('local')->download($document->chemin, $document->nom);
    }

    public function index(Request $request)
    {
        return Document::with('employe:id,nom,prenom', 'departement:id,name')
            ->withCount(['lecteurs as lectures' => fn ($q) => $q->where('lu', true)])
            ->when($request->integer('employe_id'), fn ($q, $id) => $q->where('employe_id', $id))
            ->orderByDesc('id')->get()->map(fn (Document $d) => $this->resume($d) + [
                'lectures' => $d->lectures,
                'destinataire' => $d->employe ? "{$d->employe->prenom} {$d->employe->nom}" : ($d->departement?->name ?? 'Tout le monde'),
            ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'fichier' => 'required|file|max:10240|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,txt,csv',
            'description' => 'nullable|string|max:500',
            'categorie' => 'required|in:' . implode(',', self::CATEGORIES),
            'departement_id' => 'nullable|exists:departments,id',
            'employe_id' => 'nullable|exists:employes,id',
        ]);
        $fichier = $request->file('fichier');
        $document = Document::create([
            'nom' => str_replace(['/', '\\', '%'], '-', $fichier->getClientOriginalName()),
            'description' => $d['description'] ?? null,
            'categorie' => $d['categorie'],
            'chemin' => $fichier->store('documents', 'local'),
            'type' => $fichier->extension(),
            'taille' => $fichier->getSize(),
            'departement_id' => $d['departement_id'] ?? null,
            'employe_id' => $d['employe_id'] ?? null,
        ]);

        Employe::where('statut', 'actif')->whereNotNull('user_id')
            ->when($document->employe_id, fn ($q, $id) => $q->whereKey($id))
            ->when($document->departement_id, fn ($q, $id) => $q->where('department_id', $id))
            ->pluck('user_id')
            ->each(fn ($userId) => Notification::envoyer($userId, 'Nouveau document', $document->nom, '/employe/documents'));

        return response()->json($this->resume($document), 201);
    }

    public function destroy(int $id)
    {
        $document = Document::findOrFail($id);
        Storage::disk('local')->delete($document->chemin);
        $document->delete();

        return response()->noContent();
    }

    private function resume(Document $d): array
    {
        return [
            'id' => $d->id, 'nom' => $d->nom, 'description' => $d->description, 'categorie' => $d->categorie,
            'type' => $d->type, 'taille' => $d->taille, 'date' => $d->created_at->format('Y-m-d'),
        ];
    }
}
