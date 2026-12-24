<?php

namespace App\Http\Controllers;

use App\Models\BulletinPaie;
use App\Models\ElementVariable;
use App\Models\Employe;
use App\Models\Notification;
use App\Support\CalculPaie;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Paie du mois : calculer les brouillons, les vérifier, puis les valider. */
class PaieController extends Controller
{
    public function index(Request $request)
    {
        [$mois, $annee] = $this->periode($request);

        return ['lignes' => $this->lignes($mois, $annee)];
    }

    public function calculer(Request $request)
    {
        [$mois, $annee] = $this->periode($request);
        abort_if($annee * 12 + $mois > now()->year * 12 + now()->month, 422, 'La paie d’un mois à venir ne peut pas être calculée.');
        $calcules = DB::transaction(fn () => $this->salaries($mois, $annee)
            ->filter(fn (Employe $e) => $e->statut === 'actif')
            ->filter(fn (Employe $e) => CalculPaie::calculer($e, $mois, $annee))->count());

        return ['calcules' => $calcules, 'lignes' => $this->lignes($mois, $annee)];
    }

    public function valider(Request $request)
    {
        [$mois, $annee] = $this->periode($request);
        $brouillons = BulletinPaie::with('employe:id,user_id')->where(compact('mois', 'annee'))->where('statut', 'brouillon')->get();
        abort_if($brouillons->isEmpty(), 422, 'Aucun brouillon à valider pour ce mois.');
        $negatifs = $brouillons->where('salaire_net', '<', 0)->count();
        abort_if($negatifs > 0, 422, "$negatifs bulletin(s) ont un net négatif. Corrigez les éléments variables puis recalculez.");

        DB::transaction(function () use ($brouillons, $mois, $annee) {
            foreach ($brouillons as $bulletin) {
                $bulletin->update(['statut' => 'valide']);
                Notification::envoyer($bulletin->employe->user_id, 'Bulletin de paie disponible', sprintf('Votre bulletin %02d/%d est prêt.', $mois, $annee), '/employe/bulletins');
            }
        });

        return ['valides' => $brouillons->count(), 'lignes' => $this->lignes($mois, $annee)];
    }

    /** Repasse un bulletin validé en brouillon pour le corriger. */
    public function rouvrir(int $id)
    {
        $bulletin = BulletinPaie::findOrFail($id);
        abort_unless($bulletin->statut === 'valide', 422, 'Seul un bulletin validé peut être rouvert.');
        $bulletin->update(['statut' => 'brouillon']);

        return ['lignes' => $this->lignes($bulletin->mois, $bulletin->annee)];
    }

    public function export(Request $request)
    {
        [$mois, $annee] = $this->periode($request);

        return Csv::telecharger(sprintf('paie-%d-%02d.csv', $annee, $mois),
            ['Employé', 'Département', 'Salaire de base', 'Retenue absence', 'Primes et heures sup.', 'Bonus', 'Brut', 'Cotisations', 'Impôt', 'Déductions', 'Remboursements', 'Net', 'Statut'],
            collect($this->lignes($mois, $annee))->filter(fn ($l) => $l['bulletin'])->map(fn ($l) => [
                $l['employe'], $l['departement'], ...array_values(array_diff_key($l['bulletin'], ['id' => 1, 'statut' => 1])), $l['bulletin']['statut'],
            ]));
    }

    public function elements(Request $request)
    {
        [$mois, $annee] = $this->periode($request);

        return ElementVariable::with('employe:id,nom,prenom')->where(compact('mois', 'annee'))->orderByDesc('id')->get()->map(fn ($e) => [
            'id' => $e->id, 'employe_id' => $e->employe_id, 'employe' => "{$e->employe->prenom} {$e->employe->nom}",
            'nom' => $e->nom, 'type' => $e->type, 'montant' => (float) $e->montant,
        ]);
    }

    public function creerElement(Request $request)
    {
        [$mois, $annee] = $this->periode($request);
        $d = $this->element($request);
        $this->verifierOuvert($d['employe_id'], $mois, $annee);

        return response()->json(ElementVariable::create($d + compact('mois', 'annee')), 201);
    }

    public function modifierElement(Request $request, int $id)
    {
        $element = ElementVariable::findOrFail($id);
        $d = $this->element($request);
        $this->verifierOuvert($element->employe_id, $element->mois, $element->annee);
        $this->verifierOuvert($d['employe_id'], $element->mois, $element->annee);
        $element->update($d);

        return $element;
    }

    public function supprimerElement(int $id)
    {
        $element = ElementVariable::findOrFail($id);
        $this->verifierOuvert($element->employe_id, $element->mois, $element->annee);
        $element->delete();

        return response()->noContent();
    }

    private function element(Request $request): array
    {
        return $request->validate([
            'employe_id' => 'required|exists:employes,id',
            'nom' => 'required|string|max:150',
            'type' => 'required|in:prime,bonus,deduction,remboursement',
            'montant' => 'required|numeric|min:0.01|max:100000',
        ]);
    }

    private function verifierOuvert(int $employeId, int $mois, int $annee): void
    {
        abort_if(BulletinPaie::where(['employe_id' => $employeId, 'mois' => $mois, 'annee' => $annee])->where('statut', '!=', 'brouillon')->exists(),
            422, 'Le bulletin de ce mois est déjà validé. Rouvrez-le avant de modifier ses éléments.');
    }

    private function periode(Request $request): array
    {
        $d = $request->validate(['mois' => 'required|integer|between:1,12', 'annee' => 'required|integer|between:2000,2100']);

        return [(int) $d['mois'], (int) $d['annee']];
    }

    /** Employés déjà embauchés ce mois-là : les actifs, et les partis qui ont un bulletin. */
    private function salaries(int $mois, int $annee)
    {
        return Employe::with('department:id,name')
            ->whereDate('date_embauche', '<=', now()->setDate($annee, $mois, 1)->endOfMonth())
            ->where(fn ($q) => $q->where('statut', 'actif')
                ->orWhereIn('id', BulletinPaie::where(['mois' => $mois, 'annee' => $annee])->select('employe_id')))
            ->orderBy('nom')->orderBy('prenom')->get();
    }

    private function lignes(int $mois, int $annee): array
    {
        $bulletins = BulletinPaie::where(compact('mois', 'annee'))->get()->keyBy('employe_id');

        return $this->salaries($mois, $annee)->map(function (Employe $e) use ($bulletins) {
            $b = $bulletins->get($e->id);

            return [
                'employe_id' => $e->id, 'employe' => "$e->prenom $e->nom", 'departement' => $e->department?->name,
                'bulletin' => $b ? [
                    'id' => $b->id, 'statut' => $b->statut, 'base' => (float) $b->salaire_base, 'retenue' => (float) $b->retenue_absence,
                    'primes' => (float) $b->primes, 'bonus' => (float) $b->bonus, 'brut' => $b->salaire_brut,
                    'cotisations' => (float) $b->cotisations_sociales, 'impot' => (float) $b->impots,
                    'deductions' => (float) $b->deductions, 'remboursements' => (float) $b->remboursements, 'net' => (float) $b->salaire_net,
                ] : null,
            ];
        })->all();
    }
}
