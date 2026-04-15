<?php

namespace App\Http\Controllers\Api\V1\Common;

use App\Enums\SupportTicketStatus;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Support\StoreSupportMessageRequest;
use App\Http\Requests\Api\V1\Support\StoreSupportTicketRequest;
use App\Http\Resources\Api\V1\SupportMessageResource;
use App\Http\Resources\Api\V1\SupportTicketResource;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportTicketController extends ApiController
{
    public function store(StoreSupportTicketRequest $request): JsonResponse
    {
        $user = $request->user();

        $ticket = SupportTicket::query()->create([
            'user_id' => $user->id,
            'related_order_id' => $request->validated('related_order_id'),
            'subject' => $request->validated('subject'),
            'status' => SupportTicketStatus::Open,
            'opened_by_role' => $user->role->value,
        ]);

        SupportMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'sender_user_id' => $user->id,
            'message' => $request->validated('message'),
            'is_internal' => false,
        ]);

        $ticket->load('messages.sender');

        return $this->created(new SupportTicketResource($ticket), 'Ticket created.');
    }

    public function index(Request $request): JsonResponse
    {
        $paginator = SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate((int) $request->input('per_page', 20));

        return $this->paginated(
            SupportTicketResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function show(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        return $this->ok(new SupportTicketResource($ticket));
    }

    public function messages(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        $paginator = $ticket->messages()
            ->where('is_internal', false)
            ->with('sender')
            ->orderBy('created_at')
            ->paginate((int) $request->input('per_page', 50));

        return $this->paginated(
            SupportMessageResource::collection($paginator->getCollection()),
            $paginator
        );
    }

    public function storeMessage(StoreSupportMessageRequest $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorize('reply', $ticket);

        $message = SupportMessage::query()->create([
            'support_ticket_id' => $ticket->id,
            'sender_user_id' => $request->user()->id,
            'message' => $request->validated('message'),
            'is_internal' => false,
        ]);

        $message->load('sender');

        return $this->created(new SupportMessageResource($message), 'Message sent.');
    }
}
