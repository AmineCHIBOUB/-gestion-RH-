<?php

namespace Tests\Feature;

use App\Models\BulletinPaie;
use App\Models\Conge;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccesEmployeTest extends TestCase
{
    use RefreshDatabase;

    private int $numero = 0;

    private function utilisateur(string $role): User
    {
        $n = ++$this->numero;
        $user = User::create([
            'name' => "Utilisateur $n", 'email' => "u$n@example.com", 'password' => 'secret', 'role' => $role,
        ]);
        (new Employe())->forceFill([
            'user_id' => $user->id, 'nom' => "Nom$n", 'prenom' => "Prenom$n", 'email' => "u$n@example.com",
            'poste' => 'Test', 'salaire' => 2000, 'date_embauche' => '2024-01-01',
            'numero_securite_sociale' => "NSS$n", 'statut' => 'actif',
        ])->save();

        return $user->fresh('employe');
    }

    private function bulletin(User $user): BulletinPaie
    {
        return BulletinPaie::create([
            'employe_id' => $user->employe->id, 'mois' => 1, 'annee' => 2026,
            'salaire_base' => 2000, 'salaire_net' => 1600,
        ]);
    }

    private function conge(User $user, string $statut = 'en_attente'): Conge
    {
        return Conge::create([
            'employe_id' => $user->employe->id, 'type_conge' => 'conge_paye', 'statut' => $statut,
            'date_debut' => now()->addDays(10), 'date_fin' => now()->addDays(14),
            'nombre_jours' => 5, 'motif' => 'Vacances en famille',
        ]);
    }

    public function test_un_employe_telecharge_son_bulletin(): void
    {
        $user = $this->utilisateur('employe');
        $bulletin = $this->bulletin($user);
        Sanctum::actingAs($user);

        $this->get("/api/bulletins/$bulletin->id/download")
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_un_employe_ne_telecharge_pas_le_bulletin_d_un_autre(): void
    {
        $bulletin = $this->bulletin($this->utilisateur('employe'));
        Sanctum::actingAs($this->utilisateur('employe'));

        $this->getJson("/api/bulletins/$bulletin->id/download")->assertNotFound();
        $this->getJson("/api/bulletins/$bulletin->id")->assertNotFound();
    }

    public function test_un_compte_sans_fiche_employe_n_accede_a_aucun_bulletin(): void
    {
        $bulletin = $this->bulletin($this->utilisateur('employe'));
        $this->postJson('/api/auth/register', [
            'name' => 'Inconnu', 'email' => 'inconnu@example.com',
            'password' => 'motdepasse', 'password_confirmation' => 'motdepasse',
        ])->assertCreated();
        Sanctum::actingAs(User::firstWhere('email', 'inconnu@example.com'));

        $this->getJson("/api/bulletins/$bulletin->id/download")->assertNotFound();
    }

    public function test_rh_et_admin_telechargent_tous_les_bulletins(): void
    {
        $bulletin = $this->bulletin($this->utilisateur('employe'));

        foreach (['rh', 'admin'] as $role) {
            Sanctum::actingAs($this->utilisateur($role));
            $this->get("/api/bulletins/$bulletin->id/download")->assertOk();
        }
    }

    public function test_un_employe_ne_peut_pas_approuver_son_conge(): void
    {
        $user = $this->utilisateur('employe');
        Sanctum::actingAs($user);

        $id = $this->postJson('/api/admin/conges', [
            'employe_id' => $user->employe->id, 'type_conge' => 'conge_paye', 'statut' => 'approuve',
            'date_debut' => now()->addDays(10)->toDateString(), 'date_fin' => now()->addDays(14)->toDateString(),
            'motif' => 'Vacances en famille',
        ])->assertCreated()->json('conge.id');
        $this->assertDatabaseHas('conges', ['id' => $id, 'statut' => 'en_attente']);

        $this->putJson("/api/admin/conges/$id", ['statut' => 'approuve'])->assertUnprocessable();
        $this->putJson("/api/admin/conges/$id/approve")->assertForbidden();
        $this->assertDatabaseHas('conges', ['id' => $id, 'statut' => 'en_attente']);
    }

    public function test_un_employe_modifie_son_conge_en_attente_seulement(): void
    {
        $user = $this->utilisateur('employe');
        $enAttente = $this->conge($user);
        $approuve = $this->conge($user, 'approuve');
        $autre = $this->conge($this->utilisateur('employe'));
        Sanctum::actingAs($user);

        $this->putJson("/api/admin/conges/$enAttente->id", ['motif' => 'Nouveau motif'])->assertOk();
        $this->putJson("/api/admin/conges/$approuve->id", ['motif' => 'Nouveau motif'])->assertForbidden();
        $this->putJson("/api/admin/conges/$autre->id", ['motif' => 'Nouveau motif'])->assertForbidden();
        $this->deleteJson("/api/admin/conges/$approuve->id")->assertForbidden();
        $this->deleteJson("/api/admin/conges/$enAttente->id")->assertOk();
    }

    public function test_un_employe_n_accede_pas_aux_routes_de_gestion(): void
    {
        Sanctum::actingAs($this->utilisateur('employe'));

        foreach (['/api/admin/users', '/api/admin/employes', '/api/admin/conges', '/api/bulletins/all'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
    }
}
