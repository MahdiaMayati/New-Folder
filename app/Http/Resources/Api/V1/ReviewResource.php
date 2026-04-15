<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Review */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'moderation_status' => $this->moderation_status->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'artisan' => $this->whenLoaded('artisanProfile', fn () => [
                'id' => $this->artisanProfile->id,
                'name' => $this->artisanProfile->user?->name,
            ]),
            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),
        ];
    }
}
