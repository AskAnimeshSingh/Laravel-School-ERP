<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            abort(403, 'Account inactive or unauthenticated.');
        }

        $required = [];

        foreach ($permissions as $permission) {
            foreach (explode('|', $permission) as $piece) {
                $piece = trim($piece);
                if ($piece !== '') {
                    $required[] = $piece;
                }
            }
        }

        if ($required === []) {
            return $next($request);
        }

        if (! $user->hasAnyPermission(...$required)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
