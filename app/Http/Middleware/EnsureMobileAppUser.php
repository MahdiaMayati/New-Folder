<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Support\ApiEnvelope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMobileAppUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && in_array($user->role, [UserRole::Admin, UserRole::Support], true)) {
            return ApiEnvelope::error('Staff accounts cannot use the mobile API.', 403);
        }

        return $next($request);
    }
}
