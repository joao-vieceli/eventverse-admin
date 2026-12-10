<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketCheckInController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $ticket = $this->findByCode($validated['code']);

        if (! $ticket) {
            return response()->json(['message' => 'Ingresso não encontrado.'], 404);
        }

        return response()->json(['data' => $this->format($ticket)]);
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $ticket = $this->findByCode($validated['code']);

        if (! $ticket) {
            return response()->json(['message' => 'Ingresso não encontrado.'], 404);
        }

        if ($ticket->purchase->status !== 'paid') {
            return response()->json(['message' => 'Compra do ingresso não está paga.'], 422);
        }

        if ($ticket->cancelled_at !== null) {
            return response()->json(['message' => 'Ingresso cancelado.'], 422);
        }

        if ($ticket->used_at !== null) {
            return response()->json(['message' => 'Ingresso já utilizado.'], 422);
        }

        $ticket->update(['used_at' => now()]);
        $ticket->refresh()->load(['ticketType.event', 'purchase']);

        return response()->json([
            'message' => 'Check-in realizado com sucesso.',
            'data' => $this->format($ticket),
        ]);
    }

    private function findByCode(string $code): ?Ticket
    {
        return Ticket::query()
            ->whereRaw('UPPER(code) = ?', [strtoupper(trim($code))])
            ->with(['ticketType.event', 'purchase'])
            ->first();
    }

    private function format(Ticket $ticket): array
    {
        $event = $ticket->ticketType->event;

        return [
            'id' => $ticket->id,
            'code' => $ticket->code,
            'holder_name' => $ticket->holder_name,
            'holder_email' => $ticket->holder_email,
            'ticket_type' => $ticket->ticketType->name,
            'event' => [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
            ],
            'checked_in' => $ticket->used_at !== null,
            'used_at' => $ticket->used_at?->toIso8601String(),
            'purchase_status' => $ticket->purchase->status,
        ];
    }
}
