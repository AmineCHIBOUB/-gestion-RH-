<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Trace des actions : qui a fait quoi, quand. Jamais modifiée après sa création. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'user_name', 'action', 'resource', 'details', 'ip_address'];

    public static function enregistrer(Request $request, User $user, string $action, string $resource, ?string $details = null): void
    {
        self::create([
            'user_id' => User::whereKey($user->id)->exists() ? $user->id : null,
            'user_name' => $user->name,
            'action' => $action,
            'resource' => mb_substr($resource, 0, 50),
            'details' => $details === null ? null : mb_substr($details, 0, 255),
            'ip_address' => config('app.demo') ? null : $request->ip(), // pas d'adresse de visiteur conservée en démo
        ]);
    }
}
