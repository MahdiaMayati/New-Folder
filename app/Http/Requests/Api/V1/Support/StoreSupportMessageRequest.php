<?php

namespace App\Http\Requests\Api\V1\Support;

use App\Models\SupportTicket;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var SupportTicket|null $ticket */
        $ticket = $this->route('ticket');

        return $ticket && $this->user()?->can('reply', $ticket);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:10000'],
        ];
    }
}
