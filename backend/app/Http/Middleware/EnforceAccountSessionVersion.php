<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceAccountSessionVersion
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (int) $request->session()->get('auth_session_version', 0) !== (int) $user->auth_session_version) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            abort(401, 'This session has expired. Sign in again.');
        }

        return $next($request);
    }
}
