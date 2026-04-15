<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class StoreOrderAttachmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Order|null $order */
        $order = $this->route('order');

        return $order && $this->user()?->can('addAttachment', $order);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'images' => ['required', 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'file', 'image', 'max:5120'],
        ];
    }
}
