<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Department;
use App\Models\Role;
use App\Models\Post; // Add this import at the top
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function dashboardStats(): JsonResponse
    {
        try {
            $totalUsers = User::count();
            $activeUsers = User::where('is_active', true)->count();
            $inactiveUsers = $totalUsers - $activeUsers;
            $totalDepartments = Department::count();
            
            // Fix: Always return 3 for roles as requested
            $totalRoles = 3;
            
            // Add post statistics
            $totalPosts = Post::count();
            $activePosts = Post::where('statut', 'actif')->count();
            $inactivePosts = Post::where('statut', 'inactif')->count();
            
            // Activités récentes (exemple basé sur les utilisateurs créés récemment)
            $recentActivities = User::with(['department'])
                ->latest()
                ->limit(5)
                ->get()
                ->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'description' => "Utilisateur {$user->full_name} créé",
                        'user' => 'System',
                        'timestamp' => $user->created_at,
                        'type' => 'create',
                        'icon' => 'person_add'
                    ];
                });

            return response()->json([
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'total_departments' => $totalDepartments,
                'total_roles' => $totalRoles, // Always 3
                'total_posts' => $totalPosts,
                'active_posts' => $activePosts,
                'inactive_posts' => $inactivePosts,
                'recent_activities' => $recentActivities
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Erreur lors de la récupération des statistiques',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function systemHealth(): JsonResponse
    {
        try {
            // Charge moyenne sur une minute ; indisponible sous Windows
            $cpu = function_exists('sys_getloadavg') ? round(sys_getloadavg()[0], 2) : null;

            $diskUsage = disk_free_space('/') ? 
                (1 - disk_free_space('/') / disk_total_space('/')) * 100 : 0;
            
            $memoryUsage = function_exists('memory_get_usage') ? 
                (memory_get_usage(true) / (1024 * 1024 * 1024)) * 100 : 0;

            return response()->json([
                'cpu' => $cpu,
                'memory' => min(100, $memoryUsage),
                'storage' => min(100, $diskUsage),
                'status' => 'healthy'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'cpu' => 0,
                'memory' => 0,
                'storage' => 0,
                'status' => 'error'
            ], 500);
        }
    }

}