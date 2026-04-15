<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Artisan\UpdateArtisanProfileRequest;
use App\Http\Resources\Api\V1\ArtisanProfileSelfResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArtisanProfileController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 404, 'Artisan profile not found.');

        $profile->load('serviceCategories');

        $this->authorize('view', $profile);

        return $this->ok(new ArtisanProfileSelfResource($profile));
    }

    public function update(UpdateArtisanProfileRequest $request): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 404, 'Artisan profile not found.');

        $this->authorize('update', $profile);

        $data = $request->validated();

        if (array_key_exists('category_ids', $data)) {
            $ids = $data['category_ids'];
            unset($data['category_ids']);
            if (is_array($ids)) {
                $profile->serviceCategories()->sync($ids);
            }
        }

        $profile->fill($data);
        $profile->save();

        $profile->load('serviceCategories');

        return $this->ok(new ArtisanProfileSelfResource($profile->fresh()), 'Profile updated.');
    }
}
