<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'Account is inactive.');
        }

        foreach ($roles as $role) {
            if ($role === 'admin'   && $user->isAdmin())   return $next($request);
            if ($role === 'manager' && $user->isManager()) return $next($request);
            if ($role === 'cashier' && $user->isCashier()) return $next($request);
        }

        abort(403, 'You do not have permission to access this page.');
    }
}
