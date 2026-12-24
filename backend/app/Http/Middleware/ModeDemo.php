<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * En démonstration publique, les mots de passe sont connus de tous : on bloque ce qui
 * empêcherait le visiteur suivant de se connecter, et le dépôt de fichiers par des inconnus.
 */
class ModeDemo
{
    private const BLOQUES = [
        ['PUT', 'api/auth/change-password'], ['PUT', 'api/profile'],
        ['POST', 'api/admin/users'], ['PUT', 'api/admin/users/*'], ['PATCH', 'api/admin/users/*'], ['DELETE', 'api/admin/users/*'],
        ['PUT', 'api/admin/employes/*'], ['DELETE', 'api/admin/employes/*'],
        ['POST', 'api/rh/documents'], ['DELETE', 'api/rh/documents/*'],
    ];

    public function handle(Request $request, Closure $next)
    {
        if (config('app.demo')) {
            foreach (self::BLOQUES as [$methode, $chemin]) {
                abort_if($request->isMethod($methode) && $request->is($chemin), 403, 'Action désactivée dans la démonstration en ligne.');
            }
            abort_if($request->hasFile('cv'), 403, 'L’envoi de fichiers est désactivé dans la démonstration en ligne.');
        }

        return $next($request);
    }
}
