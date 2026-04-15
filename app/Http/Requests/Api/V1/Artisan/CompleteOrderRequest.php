<?php

namespace App\Http\Requests\Api\V1\Artisan;

use Illuminate\Foundation\Http\FormRequest;

class CompleteOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order && $this->user()?->can('complete', $order);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'completion_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
