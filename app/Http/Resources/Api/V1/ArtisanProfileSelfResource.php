<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\ArtisanProfile */
class ArtisanProfileSelfResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'specialty_title' => $this->specialty_title,
            'bio' => $this->bio,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'address' => $this->address,
            'approval_status' => $this->approval_status->value,
            'approval_notes' => $this->approval_notes,
            'is_available' => $this->is_available,
            'is_accepting_orders' => $this->is_accepting_orders,
            'average_rating' => $this->average_rating !== null ? (float) $this->average_rating : null,
            'completed_orders_count' => $this->completed_orders_count,
            'profile_image_url' => $this->profile_image_path
                ? Storage::disk('public')->url($this->profile_image_path)
                : null,
            'id_proof_url' => $this->id_proof_path
                ? Storage::disk('public')->url($this->id_proof_path)
                : null,
            'profession_proof_url' => $this->profession_proof_path
                ? Storage::disk('public')->url($this->profession_proof_path)
                : null,
            'categories' => ServiceCategoryResource::collection($this->whenLoaded('serviceCategories')),
        ];
    }
}
