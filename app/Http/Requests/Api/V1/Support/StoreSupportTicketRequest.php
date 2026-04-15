<?php

namespace App\Http\Requests\Api\V1\Support;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSupportTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\SupportTicket::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:10000'],
            'related_order_id' => ['nullable', 'integer', 'exists:orders,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $orderId = $this->input('related_order_id');
            if ($orderId === null) {
                return;
            }

            $order = Order::query()->find($orderId);
            if (! $order) {
                return;
            }

            $user = $this->user();
            $allowed = $order->customer_id === $user->id;
            if (! $allowed && $user->artisanProfile) {
                $allowed = $order->artisan_profile_id === $user->artisanProfile->id;
            }

            if (! $allowed) {
                $validator->errors()->add('related_order_id', 'Invalid order reference.');
            }
        });
    }
}
