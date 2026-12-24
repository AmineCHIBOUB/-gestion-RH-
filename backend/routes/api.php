<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\CongeController;
use App\Http\Controllers\FichierController;
use App\Http\Controllers\PointageController;
use App\Http\Controllers\AdminController; // Ajouter cette ligne

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Route de test CORS
Route::get('/test', function () {
    return response()->json([
        'message' => 'CORS configuré avec succès !',
        'status' => 'success',
        'timestamp' => now(),
        'server' => 'Laravel ' . app()->version()
    ]);
});

// Profile routes with proper authentication middleware
Route::middleware('auth:sanctum')->group(function () {
    Route::get('profile', [EmployeController::class, 'myProfile']); // Mon profil
    Route::put('profile', [EmployeController::class, 'updateProfile']); // Modifier mon profil
});

// // Routes protégées par authentification
// Route::middleware('auth:sanctum')->group(function () {
    
            
        
//         // SUPPRIMER CES LIGNES (69-75) :

//         // Route::get('employes/create', [EmployeController::class, 'create']);
//         // Route::get('employes/statistics', [EmployeController::class, 'statistics']);
//         // Route::post('employes/bulk-action', [EmployeController::class, 'bulkAction']);
        
        
    
        
        
        
        
//         // === DASHBOARD RH ===
//         Route::get('dashboard/rh-stats', [AuthController::class, 'rhDashboardStats']);
//     });
    
        
        
    
    

 // Modifier mon profil
//     });

// === ROUTES PUBLIQUES ===
Route::get('/health', function () {
    return response()->json(['status' => 'OK', 'timestamp' => now()]);
});

// Route pour récupérer les informations de l'entreprise (publique)
Route::get('/company-info', function () {
    return response()->json([
        'name' => config('app.name', 'Gestion Entreprise'),
        'version' => '1.0.0',
        'contact' => 'contact@entreprise.com'
    ]);
});

// Route pour vérifier la disponibilité d'un email (publique)
Route::post('/check-email', function (Request $request) {
    $request->validate(['email' => 'required|email']);
    $exists = \App\Models\User::where('email', $request->email)->exists();
    return response()->json(['available' => !$exists]);
});

// Ajoutez ces imports en haut du fichier
use App\Http\Controllers\PaieController;
use App\Http\Controllers\RecrutementController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SettingsController;

// Routes /admin accessibles à tout utilisateur connecté (espace employé)
Route::middleware('auth:sanctum')->prefix('admin')->group(function () {
    Route::post('pointages', [PointageController::class, 'store']);
    Route::post('conges', [CongeController::class, 'store']);
    Route::get('conges/my-conges', [CongeController::class, 'myConges']);
    Route::get('conges/my-balance', [CongeController::class, 'myBalance']);
    // Le contrôleur vérifie que l'employé modifie bien son propre congé
    Route::put('conges/{conge}', [CongeController::class, 'update']);
    Route::delete('conges/{conge}', [CongeController::class, 'destroy']);
});

// Routes /admin réservées aux administrateurs et aux RH
Route::middleware(['auth:sanctum', 'rh'])->prefix('admin')->group(function () {
    Route::get('employes', [EmployeController::class, 'index']);
    Route::post('employes', [EmployeController::class, 'store']);
    Route::put('employes/{employe}', [EmployeController::class, 'update']);
    Route::delete('employes/{employe}', [EmployeController::class, 'destroy']);
    Route::get('pointages', [PointageController::class, 'index']);

    // Routes fixes avant conges/{conge}, sinon elles sont interceptées
    Route::get('conges', [CongeController::class, 'index']);
    Route::get('conges/pending', [CongeController::class, 'pending']);
    Route::get('conges/approved', [CongeController::class, 'approved']);
    Route::get('conges/rejected', [CongeController::class, 'rejected']);
    Route::get('conges/statistics', [CongeController::class, 'statistics']);
    Route::get('conges/calendar', [CongeController::class, 'calendar']);
    Route::get('conges/employee/{employeId}', [CongeController::class, 'getByEmployee']);
    Route::put('conges/{id}/approve', [CongeController::class, 'approve']);
    Route::put('conges/{id}/reject', [CongeController::class, 'reject']);
    Route::get('conges/{conge}', [CongeController::class, 'show']);

    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('posts', PostController::class);
});

// Routes /admin réservées aux administrateurs
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    // Dashboard et statistiques
    Route::get('/dashboard/stats', [AdminController::class, 'dashboardStats']);
    Route::get('/system/health', [AdminController::class, 'systemHealth']);

    // Gestion des utilisateurs
    Route::get('/users', [AdminController::class, 'getUsers']);
    Route::post('/users', [AdminController::class, 'createUser']);
    Route::put('/users/{user}', [AdminController::class, 'updateUser']);
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser']);
    Route::patch('/users/{user}/toggle-status', [AdminController::class, 'toggleUserStatus']);
    Route::patch('/users/{user}/reset-password', [AdminController::class, 'resetUserPassword']);

    // Routes pour les rôles
    Route::apiResource('roles', RoleController::class);
    Route::get('permissions', [RoleController::class, 'getPermissions']);

    // Routes pour les rapports
    Route::prefix('reports')->group(function () {
        Route::post('users', [ReportController::class, 'users']);
        Route::post('activities', [ReportController::class, 'activities']);
        Route::post('attendance', [ReportController::class, 'attendance']);
        Route::post('leaves', [ReportController::class, 'leaves']);
    });
    
    // Routes pour les logs
    Route::prefix('logs')->group(function () {
        // En POST : les filtres sont envoyés dans le corps de la requête
        Route::post('system', [LogController::class, 'system']);
        Route::post('audit', [LogController::class, 'audit']);
        Route::post('system/export', [LogController::class, 'exportSystem']);
        Route::post('audit/export', [LogController::class, 'exportAudit']);
    });
    
    // Routes pour les paramètres
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'index']);
        Route::put('/', [SettingsController::class, 'update']);
        Route::get('general', [SettingsController::class, 'getGeneral']);
        Route::put('general', [SettingsController::class, 'updateGeneral']);
        Route::get('payroll', [SettingsController::class, 'getPayroll']);
        Route::put('payroll', [SettingsController::class, 'updatePayroll']);
    });
});
// Bulletins de paie de tous les employés : administrateurs et RH uniquement
Route::middleware(['auth:sanctum', 'rh'])->group(function () {
    Route::get('/bulletins/all', [App\Http\Controllers\BulletinPaieController::class, 'getAllBulletins']);
    Route::post('/bulletins/generate-all', [App\Http\Controllers\BulletinPaieController::class, 'generateBulletinsForAllEmployees']);
    Route::get('/bulletins/download-all/{mois}/{annee}', [App\Http\Controllers\BulletinPaieController::class, 'downloadAllBulletins']);
});

// Bulletins de paie employé
Route::middleware('auth:sanctum')->group(function () {
    // Static routes first
    Route::get('/bulletins/my-bulletins', [App\Http\Controllers\BulletinPaieController::class, 'getMesBulletins']);
    Route::get('/bulletins/stats/{annee}', [App\Http\Controllers\BulletinPaieController::class, 'getStatsAnnuelles'])->whereNumber('annee');

    // Specific dynamic routes before general ones
    Route::get('/bulletins/{id}/download', [App\Http\Controllers\BulletinPaieController::class, 'downloadBulletin']);
    
    // General dynamic route LAST
    Route::get('/bulletins/{id}', [App\Http\Controllers\BulletinPaieController::class, 'getBulletin']);
});

// Routes pour les notifications
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index']);
    Route::put('/notifications/{id}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead']);
    Route::put('/notifications/mark-all-read', [App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
    Route::delete('/notifications/{id}', [App\Http\Controllers\NotificationController::class, 'destroy']);
});

// Routes pour le dashboard
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/dashboard/stats', [App\Http\Controllers\DashboardController::class, 'getStats']);
});

// Routes pour les présences RH (Admin/RH uniquement)
Route::middleware(['auth:sanctum', 'rh'])->prefix('rh')->group(function () {
    // Présences
    Route::get('/presences', [App\Http\Controllers\PresenceController::class, 'index']);
    Route::get('/presences/statistiques', [App\Http\Controllers\PresenceController::class, 'getStatistiques']);
    Route::get('/presences/export', [App\Http\Controllers\PresenceController::class, 'export']);
    Route::get('/presences/planning', [App\Http\Controllers\PresenceController::class, 'getPlanning']);
    
    // Rapports RH complets
    Route::get('/rapports/presences', [App\Http\Controllers\ReportController::class, 'rapportPresences']);
    Route::get('/rapports/conges', [App\Http\Controllers\ReportController::class, 'rapportConges']);
    Route::get('/rapports/paie', [App\Http\Controllers\ReportController::class, 'rapportPaie']);
    Route::post('/rapports/export', [App\Http\Controllers\ReportController::class, 'exportRapport']);
});

// Routes d'authentification (publiques)
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/register', [AuthController::class, 'register']);
    
    // Routes protégées par authentification
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::put('/change-password', [AuthController::class, 'changePassword']);
        Route::get('/permissions', [AuthController::class, 'permissions']);
        Route::get('/is-manager', [AuthController::class, 'isManager']);
        Route::get('/has-role/{role}', [AuthController::class, 'hasRole']);
    });
});
