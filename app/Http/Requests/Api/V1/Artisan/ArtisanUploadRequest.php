<?php

namespace App\Http\Requests\Api\V1\Artisan;

use Illuminate\Foundation\Http\FormRequest;

class ArtisanUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profile = $this->user()?->artisanProfile;

        return $profile && $this->user()?->can('update', $profile);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ];
    }
}
