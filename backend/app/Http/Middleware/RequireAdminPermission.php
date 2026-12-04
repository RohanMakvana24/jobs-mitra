<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission = 'admin.access'): Response
    {
        $user = $request->user('web');
        abort_unless($user?->canAccessAdmin(), 403);
        abort_unless(
            $permission === 'admin.access' || $user->roles()->whereHas(
                'permissions',
                fn ($query) => $query->where('slug', $permission)
            )->exists(),
            403
        );

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
