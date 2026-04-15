<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Enums\ArtisanApprovalStatus;
use App\Models\ArtisanProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Order::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service_category_id' => [
                'required',
                'integer',
                Rule::exists('service_categories', 'id')->where(fn ($q) => $q->where('is_active', true)),
            ],
            'artisan_profile_id' => ['nullable', 'integer', 'exists:artisan_profiles,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
            'scheduled_at' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $artisanId = $this->input('artisan_profile_id');
            if ($artisanId === null) {
                return;
            }

            $profile = ArtisanProfile::query()->find($artisanId);
            if (! $profile) {
                return;
            }

            if ($profile->approval_status !== ArtisanApprovalStatus::Approved) {
                $validator->errors()->add('artisan_profile_id', 'Selected artisan is not available.');
            }

            if (! $profile->is_accepting_orders) {
                $validator->errors()->add('artisan_profile_id', 'This artisan is not accepting orders.');
            }

            $categoryId = (int) $this->input('service_category_id');
            if (! $profile->serviceCategories()->where('service_categories.id', $categoryId)->exists()) {
                $validator->errors()->add('artisan_profile_id', 'This artisan does not offer the selected category.');
            }
        });
    }
}
