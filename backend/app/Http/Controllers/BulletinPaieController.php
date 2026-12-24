<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\BulletinPaie;
use App\Models\Employe;
use App\Models\Parametre;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf as PDF;

class BulletinPaieController extends Controller
{
    /**
     * Obtenir mes bulletins de paie
     * GET /bulletins/my-bulletins
     */
    public function getMesBulletins(Request $request): JsonResponse
    {
        $user = Auth::user();
        $employe = Employe::where('user_id', $user->id)->first();
        
        if (!$employe) {
            return response()->json(['error' => 'Employé non trouvé'], 404);
        }

        $query = BulletinPaie::where('employe_id', $employe->id)
            ->where('statut', '!=', 'brouillon') // un brouillon reste côté RH
            ->when($request->input('annee'), fn ($q, $annee) => $q->where('annee', $annee))
            ->when($request->input('mois'), fn ($q, $mois) => $q->where('mois', $mois))
            ->orderByDesc('annee')
            ->orderByDesc('mois');

        $bulletins = $query->paginate(min(100, max(1, $request->integer('limit', 12))));

        return response()->json([
            'bulletins' => $bulletins->getCollection()->map(fn (BulletinPaie $bulletin) => [
                'id' => $bulletin->id,
                'mois' => $bulletin->mois,
                'annee' => $bulletin->annee,
                'periode' => $this->getMoisNom($bulletin->mois) . ' ' . $bulletin->annee,
                'salaireBrut' => $bulletin->salaire_brut,
                'salaireNet' => (float) $bulletin->salaire_net,
                'statut' => $bulletin->statut,
                'dateGeneration' => $bulletin->date_generation,
                'fichierPdf' => "/bulletins/$bulletin->id/download"
            ]),
            'total' => $bulletins->total(),
            'current_page' => $bulletins->currentPage(),
            'last_page' => $bulletins->lastPage()
        ]);
    }

    /**
     * Obtenir un bulletin spécifique
     * GET /bulletins/{id}
     */
    public function getBulletin($id): JsonResponse
    {
        $user = Auth::user();
        $employe = Employe::where('user_id', $user->id)->first();
        
        if (!$employe) {
            return response()->json(['error' => 'Employé non trouvé'], 404);
        }

        $bulletin = BulletinPaie::where('id', $id)
            ->where('employe_id', $employe->id)
            ->where('statut', '!=', 'brouillon')
            ->with(['employe', 'elementsVariables'])
            ->first();

        if (!$bulletin) {
            return response()->json(['error' => 'Bulletin non trouvé'], 404);
        }

        return response()->json($bulletin);
    }

    /**
     * Télécharger un bulletin PDF
     * GET /bulletins/{id}/download
     */
    public function downloadBulletin($id)
    {
        $bulletin = BulletinPaie::where('id', $id)
            ->with(['employe.user', 'employe.post', 'employe.department'])
            ->first();
    
        if (!$bulletin) {
            return response()->json(['error' => 'Bulletin non trouvé'], 404);
        }

        // Un employé ne télécharge que ses propres bulletins, admin et RH les téléchargent tous.
        // Réponse 404 et non 403 : on ne révèle pas que le bulletin existe.
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'rh']) && ($bulletin->employe?->user_id !== $user->id || $bulletin->statut === 'brouillon')) {
            return response()->json(['error' => 'Bulletin non trouvé'], 404);
        }
    
        // Calculate additional data for PDF
        $salaireBrut = $bulletin->salaire_brut;
        $totalDeductions = $bulletin->cotisations_sociales + $bulletin->impots + $bulletin->deductions;
    
        // Prepare data for PDF
        $data = [
            'bulletin' => $bulletin,
            'entreprise' => Parametre::lire('entreprise'),
            'employe' => $bulletin->employe,
            'user' => $bulletin->employe->user,
            'post' => $bulletin->employe->post,
            'department' => $bulletin->employe->department,
            'salaire_brut' => $salaireBrut,
            'total_deductions' => $totalDeductions,
            'periode' => [
                'mois' => $bulletin->mois,
                'annee' => $bulletin->annee,
                'mois_nom' => $this->getMoisNom($bulletin->mois)
            ]
        ];
    
        try {
            // Generate PDF using the correct facade
            $pdf = PDF::loadView('bulletins.bulletin-pdf', $data);
            $pdf->setPaper('A4', 'portrait');
            
            $filename = 'bulletin_paie_' . $bulletin->employe->nom . '_' . $bulletin->employe->prenom . '_' . $bulletin->mois . '_' . $bulletin->annee . '.pdf';
            
            return $pdf->download($filename);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la génération du PDF',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get month name in French
     */
    private function getMoisNom($mois)
    {
        $moisNoms = [
            1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
            9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
        ];
        
        return $moisNoms[$mois] ?? 'Inconnu';
    }

    /**
     * Obtenir les statistiques annuelles
     * GET /bulletins/stats/{annee}
     */
    public function getStatsAnnuelles(int $annee): JsonResponse
    {
        $employe = Employe::where('user_id', Auth::id())->first();

        if (!$employe) {
            return response()->json(['error' => 'Employé non trouvé'], 404);
        }

        $bulletins = BulletinPaie::where('employe_id', $employe->id)->where('annee', $annee)->where('statut', '!=', 'brouillon')->get();

        return response()->json([
            'annee' => $annee,
            'nombreBulletins' => $bulletins->count(),
            'totalBrut' => round($bulletins->sum('salaire_brut'), 2),
            'totalNet' => round($bulletins->sum('salaire_net'), 2),
            'moyenneBrut' => round($bulletins->avg('salaire_brut') ?? 0, 2),
            'moyenneNet' => round($bulletins->avg('salaire_net') ?? 0, 2)
        ]);
    }
}
