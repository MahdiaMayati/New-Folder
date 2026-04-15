<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'title' => $this->title,
            'description' => $this->description,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'address' => $this->address,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'completion_notes' => $this->completion_notes,
            'cancelled_reason' => $this->cancelled_reason,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'service_category' => $this->when(
                $this->relationLoaded('serviceCategory') && $this->serviceCategory !== null,
                fn () => new ServiceCategoryResource($this->serviceCategory)
            ),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
                'phone' => $this->customer->phone,
            ]),
            'artisan' => $this->when(
                $this->relationLoaded('artisanProfile') && $this->artisanProfile !== null,
                fn () => new ArtisanListResource($this->artisanProfile)
            ),
            'attachments' => OrderAttachmentResource::collection($this->whenLoaded('attachments')),
        ];
    }
}
