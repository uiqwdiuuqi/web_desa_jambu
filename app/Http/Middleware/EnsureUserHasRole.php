<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (
            ! $user
            || ! $user->is_active
            || $roles === []
            || array_diff($roles, Role::SLUGS) !== []
            || ! $user->roles()->whereIn('roles.slug', $roles)->exists()
        ) {
            abort(403);
        }

        return $next($request);
    }
}