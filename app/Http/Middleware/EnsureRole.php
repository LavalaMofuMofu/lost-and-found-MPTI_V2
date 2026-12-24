<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user?->is_active || ! in_array($user->role, $roles, true)) {
            AuditLog::record('akses.ditolak', null, $user?->id);
            abort(403, 'Akun ini tidak punya akses ke halaman tersebut.');
        }

        return $next($request);
    }
}
