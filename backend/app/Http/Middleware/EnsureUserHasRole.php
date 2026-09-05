<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (! $user) {
            throw new AuthenticationException(
                'Unauthenticated.'
            );
        }

        if (
            ! $user->role
            || ! in_array($user->role->name, $roles, true)
        ) {
            abort(
                403,
                'Bu işlem için yetkiniz bulunmuyor.'
            );
        }

        return $next($request);
    }
}
