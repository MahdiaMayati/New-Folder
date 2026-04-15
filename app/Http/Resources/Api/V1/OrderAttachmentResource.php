<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\OrderAttachment */
class OrderAttachmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $disk = $this->disk ?: 'public';

        return [
            'id' => $this->id,
            'url' => Storage::disk($disk)->url($this->path),
            'original_name' => $this->original_name,
        ];
    }
}
