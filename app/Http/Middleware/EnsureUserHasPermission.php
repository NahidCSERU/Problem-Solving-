<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    /**
     * Abort the request unless the authenticated user holds one of the
     * given permissions (through a role or a direct grant).
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->hasAnyPermission($permissions),
            403,
            'You do not have permission to perform this action.'
        );

        return $next($request);
    }
}
