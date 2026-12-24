<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\AuditLog;
use App\Models\User;
use App\Http\Requests\ChangePasswordRequest;

class AuthController extends Controller
{
    /**
     * Connexion de l'utilisateur
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
    
        $user = User::where('email', $request->email)->first();

        // Pas de Auth::attempt : il ouvrirait aussi une session, qui resterait valable après l'expiration du jeton
        if ($user && Hash::check($request->password, $user->password)) {
            if (!$user->is_active) {
                return response()->json(['message' => 'Ce compte est désactivé.'], 403);
            }

            // Load the employee relation
            $user->load('employe');
            
            $token = $user->createToken('auth-token')->plainTextToken;
            AuditLog::enregistrer($request, $user, 'LOGIN', 'auth');

            return response()->json([
                'message' => 'Connexion réussie',
                'user' => $user,
                'token' => $token,
                'redirect_path' => $this->getRedirectPath($user->role)
            ]);
        }

        return response()->json([
            'message' => 'Identifiants incorrects'
        ], 401);
    }

    /**
     * Déconnexion de l'utilisateur
     */
    public function logout(Request $request)
    {
        AuditLog::enregistrer($request, $request->user(), 'LOGOUT', 'auth');

        // Supprimer le token actuel
        $request->user()->currentAccessToken()->delete();
    
        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
    }

    /**
     * Inscription d'un nouvel utilisateur
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            // L'inscription publique crée toujours un employé, les autres rôles sont attribués par un admin
            'role' => 'employe',
        ]);

        AuditLog::enregistrer($request, $user, 'CREATE', 'auth', 'Inscription');

        return response()->json([
            'message' => 'Inscription réussie',
            'user' => $user,
            'token' => $user->createToken('auth-token')->plainTextToken
        ], 201);
    }

    /**
     * Obtenir les informations de l'utilisateur connecté
     */
    public function user(Request $request)
    {
        return response()->json(Auth::user());
    }

    /**
     * Changer le mot de passe
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'message' => 'Utilisateur non authentifié.',
                    'status' => 'error'
                ], 401);
            }
            
            $validatedData = $request->validatedWithHashedPassword();
            
            // Utiliser le modèle User directement
            $user = User::findOrFail($userId);
            $user->password = $validatedData['new_password'];
            $user->save();

            // Les autres appareils connectés doivent se reconnecter
            $user->tokens()->whereKeyNot($request->user()->currentAccessToken()->id ?? 0)->delete();

            return response()->json([
                'message' => 'Mot de passe modifié avec succès',
                'status' => 'success'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors du changement de mot de passe.',
                'error' => 'Une erreur interne s\'est produite.',
                'status' => 'error'
            ], 500);
        }
    }

    /**
     * Vérifier si l'utilisateur a un rôle spécifique
     */
    public function hasRole($role)
    {
        $user = Auth::user();
        return response()->json([
            'hasRole' => $user && $user->role === $role
        ]);
    }

    /**
     * Vérifier si l'utilisateur est manager (admin ou rh)
     */
    public function isManager()
    {
        $user = Auth::user();
        return response()->json([
            'isManager' => $user && in_array($user->role, ['admin', 'rh'])
        ]);
    }

    /**
     * Obtenir les permissions de l'utilisateur
     */
    public function permissions()
    {
        $user = Auth::user();
        
        if (!$user) {
            return response()->json(['error' => 'Non authentifié'], 401);
        }

        $permissions = [];
        
        switch ($user->role) {
            case 'admin':
                $permissions = [
                    'manage_users' => true,
                    'manage_employees' => true,
                    'manage_leaves' => true,
                    'manage_payroll' => true,
                    'view_reports' => true,
                    'manage_settings' => true
                ];
                break;
                
            case 'rh':
                $permissions = [
                    'manage_employees' => true,
                    'manage_leaves' => true,
                    'view_reports' => true,
                    'manage_recruitment' => true
                ];
                break;
                
            case 'employe':
                $permissions = [
                    'view_profile' => true,
                    'request_leave' => true,
                    'view_payslip' => true
                ];
                break;
        }

        return response()->json([
            'role' => $user->role,
            'permissions' => $permissions
        ]);
    }

    /**
     * Obtenir le chemin de redirection basé sur le rôle
     */
    private function getRedirectPath($role)
    {
        switch ($role) {
            case 'admin':
                return '/admin/dashboard';
            case 'rh':
                return '/rh/dashboard';
            case 'employe':
                return '/employe/dashboard';
            default:
                return '/dashboard';
        }
    }
}
