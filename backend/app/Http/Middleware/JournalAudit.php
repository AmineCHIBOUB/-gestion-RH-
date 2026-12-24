<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Trace les modifications réussies faites par un utilisateur connecté.
 * Le contenu envoyé n'est jamais enregistré : il peut contenir un salaire ou un mot de passe.
 */
class JournalAudit
{
    private const ACTIONS = ['POST' => 'CREATE', 'PUT' => 'UPDATE', 'PATCH' => 'UPDATE', 'DELETE' => 'DELETE'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $action = self::ACTIONS[$request->method()] ?? null;
        $user = $request->user();
        // Consultations envoyées en POST : rien n'est modifié
        $lecture = $request->is('api/admin/logs/*', 'api/admin/reports/*', 'api/rh/rapports/*');
        // Connexion et déconnexion sont tracées par AuthController
        $session = $request->is('api/auth/login', 'api/auth/register', 'api/auth/logout');

        if ($action && $user && !$lecture && !$session && $response->isSuccessful()) {
            try {
                $segments = array_values(array_diff($request->segments(), ['api', 'admin', 'rh']));
                AuditLog::enregistrer($request, $user, $action, $segments[0] ?? 'api', $request->method() . ' /' . $request->path());
            } catch (\Throwable $e) {
                // L'action est déjà faite : une panne du journal ne doit pas la faire échouer
                report($e);
            }
        }

        return $response;
    }
}
