<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Enums\ArtisanApprovalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Auth\RegisterArtisanRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\ArtisanProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterArtisanController extends ApiController
{
    public function __invoke(RegisterArtisanRequest $request): JsonResponse
    {
        $data = DB::transaction(function () use ($request): array {
            $user = User::query()->create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'phone' => $request->validated('phone'),
                'password' => Hash::make($request->validated('password')),
                'role' => UserRole::Artisan,
            ]);

            $profile = ArtisanProfile::query()->create([
                'user_id' => $user->id,
                'specialty_title' => $request->validated('specialty_title'),
                'bio' => $request->validated('bio'),
                'approval_status' => ArtisanApprovalStatus::Pending,
            ]);

            $categoryIds = $request->validated('category_ids');
            if (is_array($categoryIds) && $categoryIds !== []) {
                $profile->serviceCategories()->sync($categoryIds);
            }

            return [$user, $profile];
        });

        /** @var User $user */
        $user = $data[0];

        $deviceName = $request->validated('device_name') ?: 'mobile';
        $token = $user->createToken($deviceName)->plainTextToken;

        return $this->created([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->fresh()),
        ], 'Artisan registered. Awaiting approval.');
    }
}
