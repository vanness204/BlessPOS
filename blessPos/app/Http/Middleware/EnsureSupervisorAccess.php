<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupervisorAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role?->slug !== 'tenant-supervisor') {
            return $next($request);
        }

        if ($request->routeIs('dashboard')) {
            return redirect()->route('employees.index');
        }

        abort_unless($request->routeIs(
            'profile.*',
            'employees.index',
            'employees.export.*',
            'employees.employment-status'
        ), 403);

        return $next($request);
    }
}
