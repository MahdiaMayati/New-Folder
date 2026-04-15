<?php

namespace App\Http\Requests\Api\V1\Artisan;

use Illuminate\Foundation\Http\FormRequest;

class ArtisanProfileImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profile = $this->user()?->artisanProfile;

        return $profile !== null && $this->user()?->can('update', $profile);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'image', 'max:5120'],
        ];
    }
}
