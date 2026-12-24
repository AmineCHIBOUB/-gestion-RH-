<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\Employe;
use App\Models\Pointage;
use App\Models\User;
use App\Support\Csv;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Tous les rapports ont la même forme : des chiffres clés, un graphique et un tableau.
 * L'interface n'a donc qu'une seule page de rapport, et l'export CSV est commun.
 */
class ReportController extends Controller
{
    private const RH = ['effectifs', 'conges', 'absences', 'paie', 'presences'];
    private const ADMIN = ['utilisateurs', 'activite', 'finances'];
    private const CONGES = [
        'conge_paye' => 'Congés payés', 'conge_maladie' => 'Maladie', 'conge_maternite' => 'Maternité', 'conge_paternite' => 'Paternité',
        'conge_sans_solde' => 'Sans solde', 'rtt' => 'RTT', 'formation' => 'Formation',
    ];

    private Carbon $debut;
    private Carbon $fin;

    public function rh(Request $request, string $nom)
    {
        return $this->rapport($request, $nom, self::RH);
    }

    public function admin(Request $request, string $nom)
    {
        return $this->rapport($request, $nom, self::ADMIN);
    }

    private function rapport(Request $request, string $nom, array $permis)
    {
        abort_unless(in_array($nom, $permis, true), 404);
        $d = $request->validate(['debut' => 'nullable|date', 'fin' => 'nullable|date|after_or_equal:debut', 'format' => 'nullable|in:csv']);
        $this->debut = Carbon::parse($d['debut'] ?? now()->startOfYear())->startOfDay();
        $this->fin = Carbon::parse($d['fin'] ?? now())->endOfDay();
        $rapport = $this->$nom();

        return ($d['format'] ?? null) === 'csv'
            ? Csv::telecharger("rapport-$nom.csv", $rapport['colonnes'], $rapport['lignes'])
            : $rapport;
    }

    private function effectifs(): array
    {
        $employes = Employe::with('department:id,name', 'post:id,titre')->orderBy('nom')->get();
        $actifs = $employes->where('statut', 'actif');

        return $this->forme([
            ['Employés actifs', $actifs->count()],
            ['Embauches sur la période', $employes->filter(fn ($e) => $e->date_embauche->between($this->debut, $this->fin))->count()],
            ['Ancienneté moyenne', round($actifs->avg(fn ($e) => $e->date_embauche->diffInDays(now()) / 365.25) ?? 0, 1), 'ans'],
        ], 'Employés actifs par département', $actifs->countBy(fn ($e) => $e->department?->name ?? 'Sans département')->sortDesc(),
            ['Employé', 'Département', 'Poste', 'Embauche', 'Statut'],
            $employes->map(fn ($e) => [$this->nom($e), $e->department?->name ?? '', $e->post?->titre ?? $e->poste ?? '', $e->date_embauche->format('d/m/Y'), $e->statut]));
    }

    private function conges(): array
    {
        $conges = Conge::with('employe:id,nom,prenom')
            ->whereDate('date_debut', '<=', $this->fin)->whereDate('date_fin', '>=', $this->debut)->orderByDesc('date_debut')->get();
        $approuves = $conges->where('statut', 'approuve');
        $traites = $conges->where('statut', '!=', 'en_attente')->count();

        return $this->forme([
            ['Demandes', $conges->count()],
            ['Jours approuvés', (int) $approuves->sum('nombre_jours')],
            ['Demandes acceptées', $traites ? round($approuves->count() / $traites * 100) : 0, '%'],
        ], 'Jours approuvés par type', $approuves->groupBy(fn ($c) => self::CONGES[$c->type_conge] ?? $c->type_conge)->map(fn ($g) => (int) $g->sum('nombre_jours'))->sortDesc(),
            ['Employé', 'Type', 'Du', 'Au', 'Jours', 'Statut'],
            $conges->map(fn ($c) => [$this->nom($c->employe), self::CONGES[$c->type_conge] ?? $c->type_conge, $c->date_debut->format('d/m/Y'), $c->date_fin->format('d/m/Y'), (int) $c->nombre_jours,
                ['en_attente' => 'en attente', 'approuve' => 'approuvé', 'refuse' => 'refusé'][$c->statut]]));
    }

    private function absences(): array
    {
        $pointages = $this->pointages();
        $absences = $pointages->where('statut', 'absent');
        $attendus = $pointages->whereIn('statut', ['present', 'retard', 'absent'])->count();

        return $this->forme([
            ['Jours d’absence', $absences->count()],
            ['Employés concernés', $absences->unique('employe_id')->count()],
            ['Taux d’absence', $attendus ? round($absences->count() / $attendus * 100, 1) : 0, '%'],
        ], 'Absences par mois', $this->parMois(fn ($cle) => $absences->filter(fn ($p) => $p->date_pointage->format('Y-m') === $cle)->count()),
            ['Employé', 'Département', 'Date', 'Commentaire'],
            $absences->map(fn ($p) => [$this->nom($p->employe), $p->employe->department?->name ?? '', $p->date_pointage->format('d/m/Y'), $p->commentaire ?? '']));
    }

    private function presences(): array
    {
        $pointages = $this->pointages();
        $attendus = $pointages->whereIn('statut', ['present', 'retard', 'absent']);
        $venus = $attendus->where('statut', '!=', 'absent');

        return $this->forme([
            ['Taux de présence', $attendus->count() ? round($venus->count() / $attendus->count() * 100, 1) : 0, '%'],
            ['Retards', $pointages->where('statut', 'retard')->count()],
            ['Heures travaillées', round($pointages->sum('heures_travaillees'), 1), 'h'],
        ], 'Heures travaillées par mois', $this->parMois(fn ($cle) => round($pointages->filter(fn ($p) => $p->date_pointage->format('Y-m') === $cle)->sum('heures_travaillees'), 1)),
            ['Employé', 'Présences', 'Retards', 'Absences', 'Heures'],
            $pointages->groupBy('employe_id')->map(fn ($g) => [
                $this->nom($g[0]->employe), $g->where('statut', 'present')->count(), $g->where('statut', 'retard')->count(),
                $g->where('statut', 'absent')->count(), round($g->sum('heures_travaillees'), 1),
            ])->sortBy(0));
    }

    private function paie(): array
    {
        $bulletins = $this->bulletins();

        return $this->forme([
            ['Total brut', round($bulletins->sum('salaire_brut'), 2), '€'],
            ['Total net versé', round($bulletins->sum('salaire_net'), 2), '€'],
            ['Bulletins validés', $bulletins->count()],
        ], 'Net versé par mois', $this->parMois(fn ($cle) => round($bulletins->filter(fn ($b) => $this->cle($b) === $cle)->sum('salaire_net'), 2)),
            ['Employé', 'Mois', 'Brut', 'Cotisations', 'Impôt', 'Net'],
            $bulletins->map(fn ($b) => [$this->nom($b->employe), sprintf('%02d/%d', $b->mois, $b->annee), $b->salaire_brut, (float) $b->cotisations_sociales, (float) $b->impots, (float) $b->salaire_net]));
    }

    private function finances(): array
    {
        $bulletins = $this->bulletins();
        $mois = $bulletins->groupBy(fn ($b) => $this->cle($b))->sortKeysDesc();

        return $this->forme([
            ['Masse salariale brute', round($bulletins->sum('salaire_brut'), 2), '€'],
            ['Moyenne par mois', $mois->count() ? round($bulletins->sum('salaire_brut') / $mois->count(), 2) : 0, '€'],
            ['Cotisations et impôt', round($bulletins->sum('cotisations_sociales') + $bulletins->sum('impots'), 2), '€'],
        ], 'Masse salariale brute par département',
            $bulletins->groupBy(fn ($b) => $b->employe->department?->name ?? 'Sans département')->map(fn ($g) => round($g->sum('salaire_brut'), 2))->sortDesc(),
            ['Mois', 'Bulletins', 'Brut', 'Cotisations', 'Impôt', 'Net'],
            $mois->map(fn ($g, $cle) => [Carbon::parse("$cle-01")->format('m/Y'), $g->count(), round($g->sum('salaire_brut'), 2), round($g->sum('cotisations_sociales'), 2), round($g->sum('impots'), 2), round($g->sum('salaire_net'), 2)]));
    }

    private function utilisateurs(): array
    {
        $roles = ['admin' => 'Administrateur', 'rh' => 'Ressources humaines', 'employe' => 'Employé'];
        $users = User::with('department:id,name')->orderBy('name')->get();
        $connexions = AuditLog::where('action', 'LOGIN')->whereNotNull('user_id')->selectRaw('user_id, max(created_at) as derniere')->groupBy('user_id')->pluck('derniere', 'user_id');
        $periode = AuditLog::where('action', 'LOGIN')->whereBetween('created_at', [$this->debut, $this->fin])->whereNotNull('user_id')->distinct()->count('user_id');

        return $this->forme([
            ['Comptes', $users->count()],
            ['Comptes actifs', $users->where('is_active', true)->count()],
            ['Connectés sur la période', $periode],
        ], 'Comptes par rôle', $users->countBy(fn ($u) => $roles[$u->role]),
            ['Nom', 'E-mail', 'Rôle', 'État', 'Dernière connexion'],
            $users->map(fn ($u) => [$u->name, $u->email, $roles[$u->role], $u->is_active ? 'actif' : 'désactivé',
                isset($connexions[$u->id]) ? Carbon::parse($connexions[$u->id])->timezone('Europe/Paris')->format('d/m/Y H:i') : 'jamais']));
    }

    private function activite(): array
    {
        $actions = ['CREATE' => 'Création', 'UPDATE' => 'Modification', 'DELETE' => 'Suppression', 'LOGIN' => 'Connexion', 'LOGOUT' => 'Déconnexion'];
        $total = AuditLog::whereBetween('created_at', [$this->debut, $this->fin]);
        $parAction = (clone $total)->selectRaw('action, count(*) as n')->groupBy('action')->pluck('n', 'action');
        $parUser = (clone $total)->selectRaw('user_name, count(*) as n, max(created_at) as derniere')->groupBy('user_name')->orderByDesc('n')->limit(500)->get();

        return $this->forme([
            ['Actions', (int) $parAction->sum()],
            ['Utilisateurs actifs', $parUser->count()],
            ['Suppressions', (int) ($parAction['DELETE'] ?? 0)],
        ], 'Actions par type', $parAction->mapWithKeys(fn ($n, $a) => [$actions[$a] ?? $a => (int) $n])->sortDesc(),
            ['Utilisateur', 'Actions', 'Dernière action'],
            $parUser->map(fn ($l) => [$l->user_name ?? 'Inconnu', (int) $l->n, Carbon::parse($l->derniere)->timezone('Europe/Paris')->format('d/m/Y H:i')]));
    }

    private function forme(array $chiffres, string $titre, Collection $graphique, array $colonnes, Collection $lignes): array
    {
        return [
            'debut' => $this->debut->format('Y-m-d'), 'fin' => $this->fin->format('Y-m-d'),
            'chiffres' => array_map(fn ($c) => ['libelle' => $c[0], 'valeur' => $c[1], 'unite' => $c[2] ?? ''], $chiffres),
            'graphique' => ['titre' => $titre, 'libelles' => $graphique->keys()->all(), 'valeurs' => $graphique->values()->all()],
            'colonnes' => $colonnes, 'lignes' => $lignes->values()->all(),
        ];
    }

    private function pointages(): Collection
    {
        return Pointage::with('employe.department:id,name')
            ->whereDate('date_pointage', '>=', $this->debut)->whereDate('date_pointage', '<=', $this->fin)->orderByDesc('date_pointage')->get();
    }

    /** Bulletins validés de la période : un brouillon n'est pas une dépense. */
    private function bulletins(): Collection
    {
        return BulletinPaie::with('employe.department:id,name')->where('statut', '!=', 'brouillon')
            ->whereRaw('annee * 12 + mois between ? and ?', [$this->debut->year * 12 + $this->debut->month, $this->fin->year * 12 + $this->fin->month])
            ->orderByDesc('annee')->orderByDesc('mois')->get();
    }

    private function parMois(callable $valeur): Collection
    {
        $mois = collect();
        $premier = $this->debut->copy()->startOfMonth()->max($this->fin->copy()->startOfMonth()->subMonths(23));
        for ($m = $premier; $m <= $this->fin; $m = $m->copy()->addMonth()) {
            $mois[ucfirst($m->locale('fr')->isoFormat('MMM YYYY'))] = $valeur($m->format('Y-m'));
        }

        return $mois;
    }

    private function cle(BulletinPaie $b): string
    {
        return sprintf('%d-%02d', $b->annee, $b->mois);
    }

    private function nom(Employe $e): string
    {
        return "$e->prenom $e->nom";
    }
}
