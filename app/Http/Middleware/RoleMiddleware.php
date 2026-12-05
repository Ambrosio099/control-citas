<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        abort_unless(
            $user !== null &&
            in_array($user->role, $roles, true),
            403,
            'No tienes permiso para acceder a esta sección.'
        );

        return $next($request);
    }
}
