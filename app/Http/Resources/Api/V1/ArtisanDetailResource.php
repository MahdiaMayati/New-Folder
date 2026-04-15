<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\ArtisanProfile */
class ArtisanDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user?->name,
            'specialty_title' => $this->specialty_title,
            'bio' => $this->bio,
            'average_rating' => $this->average_rating !== null ? (float) $this->average_rating : null,
            'completed_orders_count' => $this->completed_orders_count,
            'is_available' => $this->is_available,
            'is_accepting_orders' => $this->is_accepting_orders,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'address' => $this->address,
            'profile_image_url' => $this->profile_image_path
                ? Storage::disk('public')->url($this->profile_image_path)
                : null,
            'categories' => ServiceCategoryResource::collection($this->whenLoaded('serviceCategories')),
        ];
    }
}
