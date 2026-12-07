<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (
            $user?->exists &&
            $user?->tenant_id &&
            (!$user->tenant || !$user->tenant->is_active)
        ) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tenant pada akun ini sedang nonaktif.',
            ]);
        }

        return $next($request);
    }
}
