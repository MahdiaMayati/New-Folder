<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\AccountStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Support\ApiEnvelope;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends ApiController
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $user = null;

        if ($request->filled('email')) {
            $user = User::query()->where('email', $request->string('email')->toString())->first();
        } elseif ($request->filled('phone')) {
            $user = User::query()->where('phone', $request->string('phone')->toString())->first();
        }

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (in_array($user->role, [UserRole::Admin, UserRole::Support], true)) {
            return ApiEnvelope::error('Staff accounts must use the admin panel.', 403);
        }

        if (! in_array($user->role, [UserRole::Customer, UserRole::Artisan], true)) {
            return ApiEnvelope::error('This account cannot use the mobile API.', 403);
        }

        if ($user->account_status !== AccountStatus::Active) {
            throw ValidationException::withMessages([
                'email' => ['This account is not active.'],
            ]);
        }

        $deviceName = $request->string('device_name')->toString() ?: 'mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 'Logged in.');
    }
}
