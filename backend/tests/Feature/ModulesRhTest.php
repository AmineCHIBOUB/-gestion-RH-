<?php

namespace Tests\Feature;

use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employe;
use App\Models\Pointage;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModulesRhTest extends TestCase
{
    use RefreshDatabase;

    private User $rh;
    private User $lea;
    private User $tom;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->rh = User::create(['name' => 'RH', 'email' => 'rh@example.com', 'password' => 'x', 'role' => 'rh']);
        $this->lea = $this->employe('Lea', 2167); // 100 € par jour ouvré : les calculs se vérifient de tête
        $this->tom = $this->employe('Tom', 2000);
    }

    private function employe(string $prenom, float $salaire): User
    {
        $email = strtolower($prenom) . '@example.com';
        $user = User::create(['name' => $prenom, 'email' => $email, 'password' => 'x', 'role' => 'employe']);
        Employe::create(['user_id' => $user->id, 'nom' => 'Test', 'prenom' => $prenom, 'email' => $email, 'salaire' => $salaire,
            'date_embauche' => '2024-01-01', 'numero_securite_sociale' => "NSS$prenom", 'statut' => 'actif']);

        return $user->fresh('employe');
    }

    private function semaine(float $heures): array
    {
        return ['jours' => array_map(fn ($i) => ['heures' => $i < 5 ? $heures : 0, 'tache' => $i ? null : 'Réunion'], range(0, 6)), 'soumettre' => true];
    }

    public function test_une_feuille_de_temps_est_envoyee_puis_validee_une_seule_fois(): void
    {
        Sanctum::actingAs($this->lea);
        $this->getJson('/api/feuilles-temps/semaine/2026-03-04')->assertOk()->assertJsonPath('debut', '2026-03-02')->assertJsonPath('statut', 'nouvelle');
        $id = $this->putJson('/api/feuilles-temps/semaine/2026-03-04', $this->semaine(8))->assertOk()
            ->assertJsonPath('total', 40)->assertJsonPath('supplementaires', 5)->assertJsonPath('jours.0.tache', 'Réunion')->json('id');
        $this->putJson('/api/feuilles-temps/semaine/2026-03-04', $this->semaine(7))->assertStatus(422);
        $this->putJson("/api/rh/feuilles-temps/$id/decision", ['decision' => 'validee'])->assertForbidden();

        Sanctum::actingAs($this->tom);
        $this->getJson('/api/feuilles-temps')->assertOk()->assertJsonCount(0);

        Sanctum::actingAs($this->rh);
        $this->getJson('/api/rh/feuilles-temps?statut=soumise')->assertOk()->assertJsonCount(1)->assertJsonPath('0.employe', 'Lea Test');
        $this->putJson("/api/rh/feuilles-temps/$id/decision", ['decision' => 'rejetee'])->assertStatus(422); // motif obligatoire
        $this->putJson("/api/rh/feuilles-temps/$id/decision", ['decision' => 'validee'])->assertOk();
        $this->putJson("/api/rh/feuilles-temps/$id/decision", ['decision' => 'validee'])->assertStatus(422);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->lea->id, 'title' => 'Feuille de temps validée']);
    }

    public function test_une_feuille_refusee_se_corrige_et_se_renvoie(): void
    {
        Sanctum::actingAs($this->lea);
        $id = $this->putJson('/api/feuilles-temps/semaine/2026-03-02', $this->semaine(9))->json('id');
        Sanctum::actingAs($this->rh);
        $this->putJson("/api/rh/feuilles-temps/$id/decision", ['decision' => 'rejetee', 'motif' => 'Mardi férié'])->assertOk();
        Sanctum::actingAs($this->lea);
        $this->putJson('/api/feuilles-temps/semaine/2026-03-02', $this->semaine(7))->assertOk()
            ->assertJsonPath('id', $id)->assertJsonPath('statut', 'soumise')->assertJsonPath('total', 35);
    }

    public function test_un_document_personnel_reste_invisible_des_collegues(): void
    {
        Sanctum::actingAs($this->rh);
        $envoi = fn (array $plus) => $this->post('/api/rh/documents', $plus + ['fichier' => UploadedFile::fake()->create('contrat.pdf', 20, 'application/pdf'), 'categorie' => 'contrat'], ['Accept' => 'application/json']);
        $id = $envoi(['employe_id' => $this->lea->employe->id])->assertCreated()->assertJsonMissingPath('chemin')->json('id');
        $envoi([])->assertCreated();
        $this->post('/api/rh/documents', ['fichier' => UploadedFile::fake()->create('virus.php', 1), 'categorie' => 'autre'], ['Accept' => 'application/json'])->assertStatus(422);

        Sanctum::actingAs($this->tom);
        $this->getJson('/api/documents')->assertOk()->assertJsonCount(1);
        $this->getJson("/api/documents/$id/telecharger")->assertNotFound();
        $this->deleteJson("/api/rh/documents/$id")->assertForbidden();

        Sanctum::actingAs($this->lea);
        $this->get("/api/documents/$id/telecharger")->assertOk()->assertDownload('contrat.pdf');
        $this->getJson('/api/documents')->assertJsonCount(2)->assertJsonPath('1.lu', true)->assertJsonPath('0.lu', false);

        Sanctum::actingAs($this->rh);
        $chemin = Document::find($id)->chemin;
        $this->deleteJson("/api/rh/documents/$id")->assertNoContent();
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_une_annonce_ciblee_n_est_vue_que_par_son_departement(): void
    {
        $departement = Department::create(['name' => 'Technique', 'code' => 'TEC']);
        $this->lea->employe->update(['department_id' => $departement->id]);
        Sanctum::actingAs($this->rh);
        $base = ['contenu' => 'Texte', 'type_annonce' => 'rh', 'priorite' => 'normale'];
        $id = $this->postJson('/api/rh/annonces', $base + ['titre' => 'Pour la technique', 'statut' => 'publiee', 'departement_id' => $departement->id])->assertCreated()->json('id');
        $this->postJson('/api/rh/annonces', $base + ['titre' => 'Brouillon', 'statut' => 'brouillon'])->assertCreated();

        Sanctum::actingAs($this->tom);
        $this->getJson('/api/annonces')->assertOk()->assertJsonCount(0);
        Sanctum::actingAs($this->lea);
        $this->getJson('/api/annonces')->assertJsonCount(1)->assertJsonPath('0.lue', false);
        $this->postJson("/api/annonces/$id/lue")->assertNoContent();
        $this->getJson('/api/annonces')->assertJsonPath('0.lue', true);
    }

    public function test_la_paie_compte_absences_heures_sup_et_elements(): void
    {
        $lea = $this->lea->employe;
        // Semaine de 45 h : 8 h à 125 % et 2 h à 150 %, soit 13 heures payées
        Sanctum::actingAs($this->lea);
        $feuille = $this->putJson('/api/feuilles-temps/semaine/2026-03-02', $this->semaine(9))->json('id');
        Sanctum::actingAs($this->rh);
        $this->putJson("/api/rh/feuilles-temps/$feuille/decision", ['decision' => 'validee'])->assertOk();
        // Sans solde du vendredi au lundi : 2 jours ouvrés. L'absence du lundi ne compte pas deux fois,
        // celle du mercredi est couverte par un congé payé.
        foreach ([['conge_sans_solde', '2026-03-13', '2026-03-16'], ['conge_paye', '2026-03-18', '2026-03-18']] as [$type, $du, $au]) {
            Conge::create(['employe_id' => $lea->id, 'type_conge' => $type, 'date_debut' => $du, 'date_fin' => $au, 'nombre_jours' => 1, 'statut' => 'approuve', 'motif' => 'x']);
        }
        foreach (['2026-03-16', '2026-03-18', '2026-03-20'] as $jour) {
            Pointage::create(['employe_id' => $lea->id, 'date_pointage' => $jour, 'statut' => 'absent']);
        }
        $mars = ['mois' => 3, 'annee' => 2026];
        foreach ([['bonus', 100], ['remboursement', 50], ['deduction', 30]] as [$type, $montant]) {
            $this->postJson('/api/rh/paie/elements', $mars + ['employe_id' => $lea->id, 'nom' => $type, 'type' => $type, 'montant' => $montant])->assertCreated();
        }

        $this->postJson('/api/rh/paie/calculer', $mars)->assertOk()->assertJsonPath('calcules', 2);
        $b = BulletinPaie::where('employe_id', $lea->id)->firstOrFail();
        $sup = round(2167 / (35 * 52 / 12) * 13, 2);
        $this->assertEquals(300, $b->retenue_absence);
        $this->assertEquals($sup, $b->primes);
        $brut = round(2167 - 300 + $sup + 100, 2);
        $this->assertEquals($brut, $b->salaire_brut);
        $cotisations = round($brut * 0.22, 2);
        $impot = round(($brut - $cotisations) * 0.05, 2);
        $this->assertEquals(round($brut - $cotisations - $impot - 30 + 50, 2), $b->salaire_net);

        // Tant que c'est un brouillon, l'employé ne voit rien
        Sanctum::actingAs($this->lea);
        $this->getJson('/api/bulletins/my-bulletins')->assertJsonPath('total', 0);
        $this->getJson("/api/bulletins/$b->id/download")->assertNotFound();

        Sanctum::actingAs($this->rh);
        $this->postJson('/api/rh/paie/valider', $mars)->assertOk()->assertJsonPath('valides', 2);
        $this->postJson('/api/rh/paie/calculer', $mars)->assertJsonPath('calcules', 0);
        $this->postJson('/api/rh/paie/elements', $mars + ['employe_id' => $lea->id, 'nom' => 'Trop tard', 'type' => 'prime', 'montant' => 10])->assertStatus(422);
        $this->postJson("/api/rh/paie/$b->id/rouvrir")->assertOk();
        $this->assertStringContainsString('Lea Test', $this->get('/api/rh/paie/export?mois=3&annee=2026')->assertOk()->streamedContent());
    }

    public function test_le_registre_des_presences_se_corrige_et_s_importe(): void
    {
        Sanctum::actingAs($this->rh);
        $lea = $this->lea->employe->id;
        $this->putJson('/api/rh/presences/jour/2026-03-02', ['lignes' => [['employe_id' => $lea, 'statut' => 'present', 'heure_entree' => '09:00', 'heure_sortie' => '17:30', 'pause' => 60]]])
            ->assertOk()->assertJsonPath('0.employe', 'Lea Test')->assertJsonPath('0.pause', 60);
        $this->getJson('/api/rh/presences')->assertJsonPath('lignes.0.heures', 7.5);
        $this->putJson('/api/rh/presences/jour/2026-03-02', ['lignes' => [['employe_id' => $lea, 'statut' => 'present', 'heure_entree' => '09:00', 'heure_sortie' => '08:00']]])->assertStatus(422);

        $csv = "email;date;entree;sortie;pause\nlea@example.com;02/03/2026;8h00;16h00;60\ntom@example.com;2026-03-02;08:00;15:00;0\ninconnu@example.com;2026-03-02;08:00;15:00;0\n";
        $envoi = fn (bool $essai) => $this->post('/api/rh/presences/import', ['fichier' => UploadedFile::fake()->createWithContent('p.csv', $csv), 'essai' => $essai ? '1' : '0'], ['Accept' => 'application/json']);
        $envoi(true)->assertOk()->assertJsonPath('valides', 2)->assertJsonPath('erreurs.0.ligne', 4);
        $this->assertDatabaseCount('pointages', 1);
        $envoi(false)->assertOk();
        $envoi(false)->assertOk();
        $this->assertDatabaseCount('pointages', 2);
        $this->getJson('/api/rh/presences?employe_id=' . $lea)->assertJsonPath('lignes.0.heure_entree', '08:00')->assertJsonPath('lignes.0.heures', 7);
    }

    public function test_le_recrutement_suit_une_candidature_jusqu_au_cv(): void
    {
        Sanctum::actingAs($this->rh);
        $offre = ['titre' => 'Comptable', 'description' => 'Poste', 'lieu_travail' => 'Bordeaux', 'type_contrat' => 'CDI', 'statut' => 'publiee'];
        $this->postJson('/api/rh/recrutement/offres', $offre + ['salaire_min' => 3000, 'salaire_max' => 2000])->assertStatus(422);
        $id = $this->postJson('/api/rh/recrutement/offres', $offre)->assertCreated()->json('id');
        $candidat = ['offre_emploi_id' => $id, 'nom_candidat' => 'Petit', 'prenom_candidat' => 'Zoé', 'email_candidat' => 'zoe@example.com'];
        $c = $this->post('/api/rh/recrutement/candidatures', $candidat + ['cv' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('a_un_cv', true)->assertJsonMissingPath('cv_path')->json('id');
        $this->postJson('/api/rh/recrutement/candidatures', $candidat)->assertStatus(422);
        $this->patchJson("/api/rh/recrutement/candidatures/$c", ['statut' => 'en_cours', 'date_entretien' => '2026-04-01T10:00'])->assertOk()->assertJsonPath('date_entretien', '2026-04-01T10:00');
        $this->get("/api/rh/recrutement/candidatures/$c/cv")->assertOk()->assertDownload();
        $this->deleteJson("/api/rh/recrutement/offres/$id")->assertStatus(422);
        Sanctum::actingAs($this->lea);
        $this->getJson("/api/rh/recrutement/candidatures/$c/cv")->assertForbidden();
    }

    public function test_un_employe_cree_recoit_un_mot_de_passe_aleatoire(): void
    {
        $departement = Department::create(['name' => 'Finance', 'code' => 'FIN']);
        $poste = Post::create(['titre' => 'Comptable', 'department_id' => $departement->id]);
        Sanctum::actingAs($this->rh);
        $r = $this->postJson('/api/admin/employes', ['nom' => 'Petit', 'prenom' => 'Zoé', 'email' => 'zoe@example.com', 'telephone' => '0612345678', 'post_id' => $poste->id,
            'department_id' => $departement->id, 'salaire' => 2500, 'date_embauche' => '2026-01-05', 'numero_securite_sociale' => '299999999999999'])->assertCreated();
        $user = User::firstWhere('email', 'zoe@example.com');
        $this->assertFalse(Hash::check('0612345678', $user->password));
        $this->assertTrue(Hash::check($r->json('mot_de_passe_provisoire'), $user->password));

        $this->assertSame('Zoé Petit', $user->name);
        $id = $r->json('employe.id');
        $this->putJson("/api/admin/employes/$id", ['email' => 'zoe.petit@example.com'])->assertOk();
        $this->assertSame('zoe.petit@example.com', $user->fresh()->email);
        BulletinPaie::create(['employe_id' => $id, 'mois' => 1, 'annee' => 2026, 'salaire_base' => 2500, 'salaire_net' => 2000, 'statut' => 'valide']);
        $this->deleteJson("/api/admin/employes/$id")->assertStatus(422);
    }

    public function test_l_administrateur_importe_des_employes_et_regle_la_paie(): void
    {
        $departement = Department::create(['name' => 'Finance', 'code' => 'FIN']);
        Post::create(['titre' => 'Comptable', 'department_id' => $departement->id]);
        Sanctum::actingAs($this->rh);
        $this->getJson('/api/admin/settings')->assertForbidden();
        Sanctum::actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x', 'role' => 'admin']));

        $csv = "prenom;nom;email;telephone;departement;poste;salaire;date_embauche;numero_securite_sociale\n"
            . "Zoé;Petit;zoe@example.com;;Finance;Comptable;2 500,50;2026-01-05;299999999999999\n"
            . "Zoé;Petit;zoe@example.com;;Finance;Comptable;2500;2026-01-05;299999999999998\n"
            . "Max;Noir;max@example.com;;Espace;Pilote;2500;2026-01-05;199999999999999\n";
        $r = $this->post('/api/admin/donnees/import', ['fichier' => UploadedFile::fake()->createWithContent('e.csv', $csv), 'essai' => '0'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('valides', 1)->assertJsonCount(2, 'erreurs')->assertJsonCount(1, 'comptes');
        $this->assertTrue(Hash::check($r->json('comptes.0.mot_de_passe'), User::firstWhere('email', 'zoe@example.com')->password));
        $this->assertEquals(2500.5, Employe::firstWhere('email', 'zoe@example.com')->salaire);

        $this->putJson('/api/admin/settings/paie', ['taux_cotisations' => 20, 'taux_impot' => 0, 'heures_semaine' => 35, 'majoration_1' => 25, 'majoration_2' => 50])->assertOk();
        $this->getJson('/api/admin/settings')->assertJsonPath('paie.taux_cotisations', 20)->assertJsonPath('entreprise.jours_conges', 25);
        $this->putJson('/api/admin/settings/paie', ['taux_cotisations' => 900])->assertStatus(422);
    }

    public function test_tous_les_rapports_et_exports_repondent(): void
    {
        $this->artisan('db:seed')->assertSuccessful();
        Sanctum::actingAs(User::firstWhere('role', 'admin'));
        $urls = [
            ...array_map(fn ($n) => "/api/rh/rapports/$n", ['effectifs', 'conges', 'absences', 'paie', 'presences']),
            ...array_map(fn ($n) => "/api/admin/rapports/$n", ['utilisateurs', 'activite', 'finances']),
        ];
        foreach ($urls as $url) {
            $r = $this->getJson("$url?debut=2024-01-01")->assertOk()->json();
            $this->assertCount(count($r['graphique']['libelles']), $r['graphique']['valeurs'], $url);
            foreach ($r['lignes'] as $ligne) {
                $this->assertCount(count($r['colonnes']), $ligne, $url);
            }
            $this->assertStringContainsString($r['colonnes'][0], $this->get("$url?format=csv")->assertOk()->streamedContent());
        }
        foreach (['employes', 'conges', 'presences', 'bulletins'] as $type) {
            $this->assertNotEmpty($this->get("/api/admin/donnees/export/$type")->assertOk()->streamedContent());
        }
        $this->getJson('/api/rh/rapports/finances')->assertNotFound(); // rapport réservé à l'administrateur
    }

    public function test_la_demonstration_publique_protege_ses_comptes(): void
    {
        $this->getJson('/api/demo')->assertOk()->assertJsonPath('mot_de_passe', null)->assertJsonCount(0, 'comptes');
        config(['app.demo' => true]);
        $this->getJson('/api/demo')->assertJsonCount(3, 'comptes');
        Sanctum::actingAs(User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x', 'role' => 'admin']));
        $this->putJson('/api/auth/change-password', [])->assertForbidden();
        $this->deleteJson("/api/admin/users/{$this->lea->id}")->assertForbidden();
        $this->postJson('/api/rh/documents', [])->assertForbidden();
        $this->getJson('/api/admin/employes')->assertOk();
        $this->assertDatabaseMissing('audit_logs', ['ip_address' => '127.0.0.1']);
    }

    public function test_une_demande_de_conge_ne_compte_que_les_jours_travailles(): void
    {
        $this->travelTo('2027-03-01');
        Sanctum::actingAs($this->lea);
        $demande = fn (string $du, string $au, array $plus = []) => $this->postJson('/api/admin/conges', $plus + ['type_conge' => 'conge_paye', 'date_debut' => $du, 'date_fin' => $au]);
        // Du vendredi 26 au mardi 30 mars 2027 : le week-end et le lundi de Pâques ne comptent pas
        $demande('2027-03-26', '2027-03-30', ['employe_id' => $this->tom->employe->id])->assertCreated()->assertJsonPath('conge.nombre_jours', 2)
            ->assertJsonPath('conge.employe_id', $this->lea->employe->id); // jamais au nom d'un collègue
        $demande('2027-03-30', '2027-04-02')->assertStatus(422); // chevauchement
        $demande('2027-04-05', '2027-04-05')->assertCreated()->assertJsonPath('conge.nombre_jours', 1);
        $demande('2027-04-10', '2027-04-11')->assertStatus(422); // un week-end
    }

    public function test_l_administrateur_gere_les_comptes_sans_se_bloquer(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'x', 'role' => 'admin']);
        Sanctum::actingAs($admin);
        $base = ['first_name' => 'Iris', 'last_name' => 'Noir', 'email' => 'iris@example.com'];
        $this->postJson('/api/admin/users', $base + ['role' => 'employe'])->assertStatus(422);
        $r = $this->postJson('/api/admin/users', $base + ['role' => 'rh'])->assertCreated();
        $iris = User::find($r->json('id'));
        $this->assertTrue(Hash::check($r->json('mot_de_passe_provisoire'), $iris->password));
        $iris->createToken('x');
        $mdp = $this->patchJson("/api/admin/users/$iris->id/reset-password")->assertOk()->json('mot_de_passe_provisoire');
        $this->assertTrue(Hash::check($mdp, $iris->fresh()->password));
        $this->assertSame(0, $iris->tokens()->count());

        $this->putJson("/api/admin/users/{$this->lea->id}", ['first_name' => 'Léa', 'last_name' => 'Test', 'email' => 'lea.test@example.com', 'role' => 'employe'])->assertNoContent();
        $this->assertSame('lea.test@example.com', $this->lea->employe->fresh()->email);
        $this->deleteJson("/api/admin/users/{$this->lea->id}")->assertStatus(409);
        $this->deleteJson("/api/admin/users/$iris->id")->assertNoContent();

        $this->patchJson("/api/admin/users/$admin->id/toggle-status")->assertStatus(422);
        $this->deleteJson("/api/admin/users/$admin->id")->assertStatus(422);
        $this->putJson("/api/admin/users/$admin->id", ['first_name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'rh'])->assertStatus(422);
    }
}
