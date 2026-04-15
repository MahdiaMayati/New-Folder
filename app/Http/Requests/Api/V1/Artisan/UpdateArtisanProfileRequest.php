<?php

namespace App\Http\Requests\Api\V1\Artisan;

use Illuminate\Foundation\Http\FormRequest;

class UpdateArtisanProfileRequest extends FormRequest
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
            'specialty_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'bio' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'category_ids' => ['sometimes', 'nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:service_categories,id'],
            'is_available' => ['sometimes', 'boolean'],
            'is_accepting_orders' => ['sometimes', 'boolean'],
        ];
    }
}
