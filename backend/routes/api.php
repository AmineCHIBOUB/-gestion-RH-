<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnnonceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BulletinPaieController;
use App\Http\Controllers\CongeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DonneesController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\FeuilleTempsController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaieController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PresenceController;
use App\Http\Controllers\RecrutementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');

// --- Public ---------------------------------------------------------------
Route::get('health', fn () => response()->json(['status' => 'OK', 'timestamp' => now()]));
Route::get('demo', fn () => ['mot_de_passe' => config('app.demo') ? 'password123' : null, 'comptes' => config('app.demo') ? [
    ['role' => 'Administrateur', 'email' => 'admin@admin.com'],
    ['role' => 'Ressources humaines', 'email' => 'rh@rh.com'],
    ['role' => 'Employé', 'email' => 'employe@employe.com'],
] : []]);
// Pas d'inscription libre : les comptes sont créés par les RH ou l'administrateur
Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// --- Tout utilisateur connecté ----------------------------------------------
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->controller(AuthController::class)->group(function () {
        Route::post('logout', 'logout');
        Route::get('user', 'user');
        Route::put('change-password', 'changePassword');
        Route::get('permissions', 'permissions');
        Route::get('is-manager', 'isManager');
        Route::get('has-role/{role}', 'hasRole');
    });

    Route::get('profile', [EmployeController::class, 'myProfile']);
    Route::put('profile', [EmployeController::class, 'updateProfile']);

    Route::prefix('notifications')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index');
        Route::put('mark-all-read', 'markAllAsRead');
        Route::put('{id}/read', 'markAsRead');
        Route::delete('{id}', 'destroy');
    });

    Route::prefix('bulletins')->controller(BulletinPaieController::class)->group(function () {
        Route::get('my-bulletins', 'getMesBulletins');
        Route::get('stats/{annee}', 'getStatsAnnuelles')->whereNumber('annee');
        Route::get('{id}/download', 'downloadBulletin');
        Route::get('{id}', 'getBulletin');
    });

    Route::get('annonces', [AnnonceController::class, 'mesAnnonces']);
    Route::post('annonces/{id}/lue', [AnnonceController::class, 'lire']);

    Route::get('documents', [DocumentController::class, 'mesDocuments']);
    Route::get('documents/{id}/telecharger', [DocumentController::class, 'telecharger']);

    Route::get('feuilles-temps', [FeuilleTempsController::class, 'mesFeuilles']);
    Route::get('feuilles-temps/semaine/{jour}', [FeuilleTempsController::class, 'semaine']);
    Route::put('feuilles-temps/semaine/{jour}', [FeuilleTempsController::class, 'enregistrer']);

    // Congés de l'employé connecté : le contrôleur vérifie à qui appartient chaque demande
    Route::prefix('admin/conges')->controller(CongeController::class)->group(function () {
        Route::post('/', 'store');
        Route::get('my-conges', 'myConges');
        Route::get('my-balance', 'myBalance');
        Route::put('{conge}', 'update')->whereNumber('conge');
        Route::delete('{conge}', 'destroy')->whereNumber('conge');
    });
});

// --- RH et administrateurs ----------------------------------------------------
Route::middleware(['auth:sanctum', 'rh'])->prefix('admin')->group(function () {
    Route::get('employes/export', [EmployeController::class, 'export']);
    Route::apiResource('employes', EmployeController::class)->whereNumber('employe');

    Route::prefix('conges')->controller(CongeController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('pending', 'pending');
        Route::get('approved', 'approved');
        Route::get('rejected', 'rejected');
        Route::get('statistics', 'statistics');
        Route::get('calendar', 'calendar');
        Route::get('employee/{employeId}', 'getByEmployee');
        Route::put('{id}/approve', 'approve');
        Route::put('{id}/reject', 'reject');
        Route::get('{conge}', 'show')->whereNumber('conge');
    });

    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('posts', PostController::class);
});

Route::middleware(['auth:sanctum', 'rh'])->prefix('rh')->group(function () {
    Route::get('annonces', [AnnonceController::class, 'index']);
    Route::post('annonces', [AnnonceController::class, 'store']);
    Route::put('annonces/{id}', [AnnonceController::class, 'update']);
    Route::delete('annonces/{id}', [AnnonceController::class, 'destroy']);

    Route::get('documents', [DocumentController::class, 'index']);
    Route::post('documents', [DocumentController::class, 'store']);
    Route::delete('documents/{id}', [DocumentController::class, 'destroy']);

    Route::get('feuilles-temps', [FeuilleTempsController::class, 'index']);
    Route::put('feuilles-temps/{id}/decision', [FeuilleTempsController::class, 'decider']);

    Route::prefix('presences')->controller(PresenceController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('jour/{jour}', 'jour');
        Route::put('jour/{jour}', 'enregistrerJour');
        Route::get('export', 'export');
        Route::post('import', 'importer');
        Route::put('{id}', 'update');
        Route::delete('{id}', 'destroy');
    });

    Route::prefix('paie')->controller(PaieController::class)->group(function () {
        Route::get('/', 'index');
        Route::post('calculer', 'calculer');
        Route::post('valider', 'valider');
        Route::post('{id}/rouvrir', 'rouvrir');
        Route::get('export', 'export');
        Route::get('elements', 'elements');
        Route::post('elements', 'creerElement');
        Route::put('elements/{id}', 'modifierElement');
        Route::delete('elements/{id}', 'supprimerElement');
    });

    Route::prefix('recrutement')->controller(RecrutementController::class)->group(function () {
        Route::get('offres', 'offres');
        Route::post('offres', 'creerOffre');
        Route::put('offres/{id}', 'modifierOffre');
        Route::delete('offres/{id}', 'supprimerOffre');
        Route::get('candidatures', 'candidatures');
        Route::post('candidatures', 'creerCandidature');
        Route::patch('candidatures/{id}', 'modifierCandidature');
        Route::delete('candidatures/{id}', 'supprimerCandidature');
        Route::get('candidatures/{id}/cv', 'cv');
    });

    Route::get('rapports/{nom}', [ReportController::class, 'rh']);
});

// --- Administrateurs ------------------------------------------------------------
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::controller(AdminController::class)->group(function () {
        Route::get('dashboard/stats', 'dashboardStats');
        Route::get('system/health', 'systemHealth');
    });

    Route::apiResource('users', UserController::class)->except('show');
    Route::patch('users/{user}/toggle-status', [UserController::class, 'basculer']);
    Route::patch('users/{user}/reset-password', [UserController::class, 'reinitialiserMotDePasse']);

    Route::get('roles', [RoleController::class, 'index']);
    Route::get('rapports/{nom}', [ReportController::class, 'admin']);

    // En POST : les filtres sont envoyés dans le corps de la requête
    Route::prefix('logs')->controller(LogController::class)->group(function () {
        Route::post('system', 'system');
        Route::post('audit', 'audit');
        Route::post('system/export', 'exportSystem');
        Route::post('audit/export', 'exportAudit');
    });

    Route::get('settings', [SettingsController::class, 'index']);
    Route::put('settings/{cle}', [SettingsController::class, 'update']);

    Route::get('donnees/modele', [DonneesController::class, 'modele']);
    Route::post('donnees/import', [DonneesController::class, 'importer']);
    Route::get('donnees/export/{type}', [DonneesController::class, 'exporter']);
});

Route::any('{adresse}', fn () => response()->json(['message' => 'Adresse inconnue.'], 404))->where('adresse', '.*');
