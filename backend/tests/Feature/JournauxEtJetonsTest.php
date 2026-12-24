<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class JournauxEtJetonsTest extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(string $role): User
    {
        return User::create([
            'name' => ucfirst($role), 'email' => "$role@example.com", 'password' => Hash::make('motdepasse'), 'role' => $role,
        ]);
    }

    private function connexion(string $email): string
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'motdepasse'])
            ->assertOk()->json('token');
    }

    private function avecJeton(string $jeton): static
    {
        // Oublie l'utilisateur de la requête précédente
        $this->app['auth']->forgetGuards();

        return $this->withToken($jeton);
    }

    public function test_le_jeton_expire_apres_la_duree_prevue(): void
    {
        $this->utilisateur('employe');
        $jeton = $this->connexion('employe@example.com');

        $this->travel(7)->hours();
        $this->avecJeton($jeton)->getJson('/api/auth/user')->assertOk();
        $this->travel(2)->hours();
        $this->avecJeton($jeton)->getJson('/api/auth/user')->assertUnauthorized();
    }

    public function test_la_deconnexion_invalide_le_jeton(): void
    {
        $this->utilisateur('employe');
        $jeton = $this->connexion('employe@example.com');

        $this->avecJeton($jeton)->postJson('/api/auth/logout')->assertOk();
        $this->avecJeton($jeton)->getJson('/api/auth/user')->assertUnauthorized();
        $this->assertSame(['LOGIN', 'LOGOUT'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_un_compte_desactive_est_bloque(): void
    {
        $user = $this->utilisateur('employe');
        $jeton = $this->connexion('employe@example.com');
        $admin = $this->utilisateur('admin')->createToken('test')->plainTextToken;

        $this->avecJeton($admin)->patchJson("/api/admin/users/$user->id/toggle-status")->assertOk();

        $this->avecJeton($jeton)->getJson('/api/auth/user')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => 'employe@example.com', 'password' => 'motdepasse'])->assertForbidden();
    }

    public function test_les_modifications_sont_tracees_sans_leur_contenu(): void
    {
        Sanctum::actingAs($this->utilisateur('admin'));

        $this->postJson('/api/admin/departments', ['name' => 'Comptabilite', 'nom' => 'Comptabilite', 'code' => 'CPT', 'description' => 'SECRET-123'])
            ->assertSuccessful();
        $this->getJson('/api/admin/departments')->assertOk(); // une lecture n'est pas tracée
        $this->postJson('/api/admin/departments', [])->assertUnprocessable(); // un échec non plus

        $this->assertDatabaseCount('audit_logs', 1);
        $this->assertDatabaseHas('audit_logs', ['user_name' => 'Admin', 'action' => 'CREATE', 'resource' => 'departments']);
        $this->assertStringNotContainsString('SECRET-123', AuditLog::first()->toJson());

        $this->postJson('/api/admin/logs/audit', ['action' => 'CREATE'])
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.user', 'Admin');
        $this->postJson('/api/admin/logs/audit', ['action' => 'DELETE'])->assertOk()->assertJsonCount(0);
        $this->postJson('/api/admin/logs/audit', ['dateFrom' => now()->addDay()->toIso8601String()])->assertOk()->assertJsonCount(0);
        $this->assertDatabaseCount('audit_logs', 1); // consulter le journal ne le remplit pas
    }

    public function test_le_journal_systeme_lit_le_vrai_fichier(): void
    {
        $fichier = tempnam(sys_get_temp_dir(), 'log');
        file_put_contents($fichier, implode("\n", [
            '[2026-12-20 08:00:00] local.INFO: Démarrage',
            '[2026-12-21 09:30:00] local.ERROR: Base indisponible {"exception":"/chemin/secret"}',
            '#0 /chemin/secret/trace.php(12)',
        ]));
        config(['logging.channels.single.path' => $fichier]);
        Sanctum::actingAs($this->utilisateur('admin'));

        $this->postJson('/api/admin/logs/system')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('0.message', 'Base indisponible')->assertJsonPath('0.level', 'error')
            ->assertDontSee('secret');
        $this->postJson('/api/admin/logs/system', ['level' => 'INFO'])->assertJsonCount(1);
        $this->postJson('/api/admin/logs/system', ['dateTo' => '2026-12-20'])->assertJsonCount(1);

        $csv = $this->postJson('/api/admin/logs/system/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Base indisponible', $csv);
        unlink($fichier);
    }

    public function test_les_journaux_sont_reserves_aux_administrateurs(): void
    {
        foreach (['employe', 'rh'] as $role) {
            Sanctum::actingAs($this->utilisateur($role));
            foreach (['system', 'audit', 'system/export', 'audit/export'] as $page) {
                $this->postJson("/api/admin/logs/$page")->assertForbidden();
            }
        }
    }
}
