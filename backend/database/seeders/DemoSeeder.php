<?php

namespace Database\Seeders;

use App\Models\Annonce;
use App\Models\BulletinPaie;
use App\Models\Candidature;
use App\Models\Conge;
use App\Models\Department;
use App\Models\Document;
use App\Models\ElementVariable;
use App\Models\Employe;
use App\Models\FeuilleTemps;
use App\Models\Notification;
use App\Models\OffreEmploi;
use App\Models\Parametre;
use App\Models\Pointage;
use App\Models\Post;
use App\Models\User;
use App\Support\CalculPaie;
use App\Support\JoursOuvres;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/** Une petite entreprise entièrement fictive. Les dates suivent le jour de l'installation. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (OffreEmploi::exists()) {
            return;
        }
        mt_srand(7); // mêmes données à chaque installation

        Parametre::ecrire('entreprise', ['nom' => 'Atelier Garonne (démo)', 'email' => 'contact@atelier-garonne.example', 'telephone' => '05 00 00 00 00', 'adresse' => '1 quai de la Démonstration, 33000 Bordeaux']);
        $employes = $this->equipe();
        $rh = User::firstWhere('role', 'rh');
        $this->conges($employes, $rh);
        $this->presences($employes);
        $this->feuilles($employes, $rh);
        $this->paie($employes);
        $this->recrutement($rh);
        $this->communication($employes, $rh);
    }

    private function equipe()
    {
        $postes = [];
        foreach (['TEC' => ['Technique', ['Développeuse', 'Technicien réseau']], 'FIN' => ['Finance', ['Comptable']], 'COM' => ['Commercial', ['Chargée de clientèle', 'Commercial', 'Assistante marketing']]] as $code => [$nom, $titres]) {
            $departement = Department::firstOrCreate(['code' => $code], ['name' => $nom, 'statut' => 'actif']);
            foreach ($titres as $titre) {
                $postes[] = Post::firstOrCreate(['titre' => $titre, 'department_id' => $departement->id], ['statut' => 'actif']);
            }
        }
        $employes = Employe::whereHas('user', fn ($q) => $q->where('email', 'like', '%@employe.com'))->orderBy('id')->get();
        foreach ($employes as $i => $e) {
            $poste = $postes[$i % count($postes)];
            $e->update(['post_id' => $poste->id, 'department_id' => $poste->department_id, 'telephone' => sprintf('06 00 00 00 %02d', $i + 1),
                'adresse' => ($i + 2) . ' rue de l’Exemple, 33000 Bordeaux', 'date_embauche' => now()->subMonths(8 + 9 * $i)->startOfMonth()]);
            $e->user->update(['name' => "$e->prenom $e->nom", 'first_name' => $e->prenom, 'last_name' => $e->nom, 'department_id' => $poste->department_id, 'post_id' => $poste->id]);
        }
        Department::where('code', 'DEMO')->whereDoesntHave('employes')->delete();

        return $employes->load('user');
    }

    private function conges($employes, User $rh): void
    {
        $lundi = now()->startOfWeek();
        foreach ([[0, -9, 5, 'conge_paye', 'approuve', 'Vacances en famille'], [1, -5, 1, 'conge_sans_solde', 'approuve', 'Démarches personnelles'], [3, -3, 2, 'rtt', 'approuve', 'Pont'],
            [2, 2, 5, 'conge_paye', 'approuve', 'Séjour à la montagne'], [4, 1, 3, 'formation', 'approuve', 'Formation relation client'], [0, 4, 5, 'conge_paye', 'en_attente', 'Vacances'],
            [5, 3, 1, 'rtt', 'en_attente', 'Rendez-vous personnel'], [1, 5, 4, 'conge_paye', 'en_attente', 'Vacances scolaires'], [3, 0, 2, 'conge_paye', 'refuse', 'Demande tardive']] as [$i, $semaine, $jours, $type, $statut, $motif]) {
            $debut = $lundi->copy()->addWeeks($semaine);
            Conge::create(['employe_id' => $employes[$i]->id, 'type_conge' => $type, 'date_debut' => $debut, 'date_fin' => $debut->copy()->addDays($jours - 1), 'nombre_jours' => JoursOuvres::compter($debut, $debut->copy()->addDays($jours - 1)),
                'motif' => $motif, 'statut' => $statut, 'date_demande' => $debut->copy()->subWeeks(4)->min(now()), 'approuve_par' => $statut === 'en_attente' ? null : $rh->id]);
        }
    }

    private function presences($employes): void
    {
        $lignes = [];
        foreach ($employes as $i => $e) {
            $conges = Conge::where('employe_id', $e->id)->where('statut', 'approuve')->get();
            for ($jour = now()->subWeeks(12)->startOfWeek(); $jour < today(); $jour = $jour->copy()->addDay()) {
                if (!JoursOuvres::estOuvre($jour)) {
                    continue;
                }
                $hasard = mt_rand(1, 100);
                $statut = $conges->contains(fn ($c) => $jour->between($c->date_debut, $c->date_fin)) ? 'conge' : ($hasard <= 2 ? 'absent' : ($hasard <= 8 ? 'retard' : 'present'));
                $present = in_array($statut, ['present', 'retard']);
                $entree = $statut === 'retard' ? $jour->copy()->setTime(9, mt_rand(10, 45)) : $jour->copy()->setTime(8, mt_rand(20, 59));
                $sortie = $jour->copy()->setTime(17, mt_rand(0, 40));
                $lignes[] = ['employe_id' => $e->id, 'date_pointage' => $jour->format('Y-m-d'), 'statut' => $statut, 'heure_entree' => $present ? $entree : null, 'heure_sortie' => $present ? $sortie : null,
                    'heures_travaillees' => $present ? round(($entree->diffInMinutes($sortie) - 60) / 60, 2) : null, 'created_at' => now(), 'updated_at' => now()];
            }
        }
        foreach (array_chunk($lignes, 200) as $lot) {
            Pointage::insert($lot);
        }
    }

    private function feuilles($employes, User $rh): void
    {
        $taches = ['Suivi des dossiers', 'Réunion d’équipe', 'Support', 'Projet en cours', 'Rendez-vous client'];
        foreach ($employes as $i => $e) {
            foreach ([6, 5, 4, 3, 2, 1] as $avant) {
                $lundi = now()->startOfWeek()->subWeeks($avant);
                $statut = $avant > 1 ? 'validee' : ['soumise', 'soumise', 'brouillon', 'soumise', 'rejetee', 'validee'][$i];
                $heures = [7, 7, 7, 7, 7 + ($i + $avant) % 4];
                $total = array_sum($heures);
                $feuille = FeuilleTemps::create(['employe_id' => $e->id, 'annee' => $lundi->isoWeekYear, 'semaine' => $lundi->isoWeek, 'date_debut' => $lundi, 'date_fin' => $lundi->copy()->addDays(6),
                    'heures_totales' => $total, 'heures_regulieres' => min(35, $total), 'heures_supplementaires' => max(0, $total - 35), 'statut' => $statut,
                    'date_soumission' => $statut === 'brouillon' ? null : $lundi->copy()->addDays(4), 'valide_par' => in_array($statut, ['validee', 'rejetee']) ? $rh->id : null]);
                foreach ($heures as $j => $h) {
                    $feuille->saisiesTemps()->create(['date_travail' => $lundi->copy()->addDays($j), 'heures_travaillees' => $h, 'tache' => $taches[($i + $j) % 5]]);
                }
            }
        }
    }

    private function paie($employes): void
    {
        for ($avant = 6; $avant >= 1; $avant--) {
            $mois = now()->startOfMonth()->subMonths($avant);
            if ($avant % 2) {
                ElementVariable::create(['employe_id' => $employes[$avant % 6]->id, 'nom' => 'Prime d’objectif', 'type' => 'prime', 'montant' => 150, 'mois' => $mois->month, 'annee' => $mois->year]);
            }
            foreach ($employes as $e) {
                if ($e->date_embauche <= $mois->copy()->endOfMonth()) {
                    CalculPaie::calculer($e, $mois->month, $mois->year)?->update(['statut' => 'valide', 'date_generation' => $mois->copy()->endOfMonth()]);
                }
            }
        }
        foreach ([[0, 'Remboursement transport', 'remboursement', 42.5], [4, 'Bonus de fin de projet', 'bonus', 200]] as [$i, $nom, $type, $montant]) {
            ElementVariable::create(['employe_id' => $employes[$i]->id, 'nom' => $nom, 'type' => $type, 'montant' => $montant, 'mois' => now()->month, 'annee' => now()->year]);
        }
    }

    private function recrutement(User $rh): void
    {
        $offres = [];
        foreach ([['Développeur web', 'CDI', 32000, 40000, 'publiee', 'Vous développez les outils internes avec une équipe de trois personnes.', 'Une première expérience en développement web.'],
            ['Assistant RH en alternance', 'CDD', 14000, 18000, 'publiee', 'Vous aidez à la gestion des congés et des recrutements.', 'Étudiant en licence ou master.'],
            ['Commercial sédentaire', 'CDI', 28000, 35000, 'pourvue', 'Vous suivez un portefeuille de clients existants.', 'Aisance au téléphone.']] as [$titre, $contrat, $min, $max, $statut, $texte, $exigences]) {
            $offres[] = OffreEmploi::create(['titre' => $titre, 'description' => $texte, 'exigences' => $exigences, 'lieu_travail' => 'Bordeaux', 'type_contrat' => $contrat, 'salaire_min' => $min, 'salaire_max' => $max,
                'date_publication' => now()->subDays(25), 'date_expiration' => now()->addDays(30), 'statut' => $statut, 'created_by' => $rh->id]);
        }
        foreach ([[0, 'Nadia', 'Lefort', 'nouvelle', 2], [0, 'Karim', 'Osei', 'en_cours', 9], [0, 'Paul', 'Garnier', 'refusee', 14], [1, 'Lucie', 'Tran', 'nouvelle', 1], [1, 'Mehdi', 'Faure', 'en_cours', 6], [2, 'Sarah', 'Klein', 'acceptee', 20]] as [$o, $prenom, $nom, $statut, $jours]) {
            Candidature::create(['offre_emploi_id' => $offres[$o]->id, 'nom_candidat' => $nom, 'prenom_candidat' => $prenom, 'email_candidat' => strtolower("$prenom.$nom@candidat.example"), 'telephone_candidat' => '07 00 00 00 00',
                'lettre_motivation' => 'Votre offre correspond à mon parcours et je souhaite vous rencontrer.', 'statut' => $statut, 'date_candidature' => now()->subDays($jours),
                'date_entretien' => $statut === 'en_cours' ? now()->addDays($jours)->setTime(10, 0) : null]);
        }
    }

    private function communication($employes, User $rh): void
    {
        foreach ([['Fermeture des bureaux', 'Les bureaux seront fermés les jours fériés. Pensez à poser vos congés à l’avance.', 'generale', 'haute', true, 2],
            ['Formation aux gestes de premiers secours', 'Une session est proposée à toute l’équipe. Inscription auprès des RH.', 'formation', 'normale', false, 6],
            ['Mise à jour du règlement intérieur', 'La nouvelle version est disponible dans « Mes documents ».', 'rh', 'normale', false, 12]] as [$titre, $texte, $type, $priorite, $epinglee, $jours]) {
            Annonce::create(['titre' => $titre, 'contenu' => $texte, 'type_annonce' => $type, 'priorite' => $priorite, 'epinglee' => $epinglee, 'date_debut' => now()->subDays($jours), 'cree_par' => $rh->id, 'statut' => 'publiee']);
        }
        $documents = [['Règlement intérieur.pdf', 'reglement', 'Règles de vie dans l’entreprise', null], ['Guide des congés.pdf', 'note', 'Comment poser et suivre un congé', null]];
        foreach ($employes as $e) {
            $documents[] = ["Contrat de travail $e->nom.pdf", 'contrat', 'Exemplaire signé', $e];
        }
        foreach ($documents as [$nom, $categorie, $texte, $e]) {
            $titre = substr($nom, 0, -4);
            $contenu = Pdf::loadHTML('<meta charset="utf-8"><body style="font-family:DejaVu Sans"><h1>' . e($titre) . '</h1><p>Document fictif de démonstration.</p></body>')->output();
            $chemin = 'documents/demo-' . md5($nom) . '.pdf';
            Storage::disk('local')->put($chemin, $contenu);
            Document::create(['nom' => $nom, 'description' => $texte, 'categorie' => $categorie, 'chemin' => $chemin, 'type' => 'pdf', 'taille' => strlen($contenu), 'employe_id' => $e?->id]);
        }
        foreach ($employes as $e) {
            Notification::envoyer($e->user_id, 'Bienvenue', 'Vos bulletins, vos congés et vos documents sont ici.', '/employe/dashboard');
        }
        Notification::envoyer($rh->id, 'Demandes de congé', 'Trois demandes attendent votre réponse.', '/rh/conges');
    }
}
