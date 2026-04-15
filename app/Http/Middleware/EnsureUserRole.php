<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ApiEnvelope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (! $user) {
            return ApiEnvelope::error('Unauthenticated.', 401);
        }

        $expected = UserRole::tryFrom($role);

        if (! $expected || $user->role !== $expected) {
            return ApiEnvelope::error('Forbidden.', 403);
        }

        return $next($request);
    }
}
