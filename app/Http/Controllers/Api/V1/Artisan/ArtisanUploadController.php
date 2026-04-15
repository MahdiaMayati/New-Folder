<?php

namespace App\Http\Controllers\Api\V1\Artisan;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Artisan\ArtisanProfileImageRequest;
use App\Http\Requests\Api\V1\Artisan\ArtisanUploadRequest;
use App\Http\Resources\Api\V1\ArtisanProfileSelfResource;
use Illuminate\Http\JsonResponse;

class ArtisanUploadController extends ApiController
{
    public function profileImage(ArtisanProfileImageRequest $request): JsonResponse
    {
        return $this->storeFile($request, 'profile_image_path', 'profile-images');
    }

    public function idProof(ArtisanUploadRequest $request): JsonResponse
    {
        return $this->storeFile($request, 'id_proof_path', 'id-proofs');
    }

    public function professionProof(ArtisanUploadRequest $request): JsonResponse
    {
        return $this->storeFile($request, 'profession_proof_path', 'profession-proofs');
    }

    protected function storeFile(ArtisanProfileImageRequest|ArtisanUploadRequest $request, string $field, string $folder): JsonResponse
    {
        $profile = $request->user()->artisanProfile;
        abort_if(! $profile, 404, 'Artisan profile not found.');

        $this->authorize('update', $profile);

        $file = $request->file('file');
        $path = $file->store("artisan-profiles/{$profile->id}/{$folder}", 'public');

        $profile->update([$field => $path]);
        $profile->load('serviceCategories');

        return $this->ok(new ArtisanProfileSelfResource($profile->fresh()), 'File uploaded.');
    }
}
