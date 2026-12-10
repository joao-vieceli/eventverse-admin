<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $purchases = Purchase::with(['user:id,name,email', 'event:id,name,slug', 'tickets.ticketType.event'])
            ->orderByDesc('created_at')
            ->when($request->event_id, fn ($q) => $q->where(fn ($w) => $w->where('purchases.event_id', $request->event_id)
                ->orWhereHas('tickets.ticketType', fn ($tt) => $tt->where('event_id', $request->event_id))))
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->get()
            ->map(fn (Purchase $p) => [
                'id' => $p->id,
                'user' => $p->user->only(['id', 'name', 'email']),
                'event' => $p->event?->only(['id', 'name', 'slug']),
                'events' => $p->distinctEvents()->map(fn ($e) => $e->only(['id', 'name', 'slug']))->values(),
                'total_amount' => (float) $p->total_amount,
                'payment_method' => $p->payment_method,
                'status' => $p->status,
                'paid_at' => $p->paid_at?->toIso8601String(),
                'refunded_at' => $p->refunded_at?->toIso8601String(),
                'refund_reason' => $p->refund_reason,
                'created_at' => $p->created_at->toIso8601String(),
                'tickets_count' => $p->tickets->count(),
            ]);

        return response()->json(['data' => $purchases]);
    }

    public function show(Purchase $purchase): JsonResponse
    {
        $purchase->load(['user:id,name,email', 'event:id,name,slug', 'tickets.ticketType.event']);

        return response()->json([
            'data' => [
                'id' => $purchase->id,
                'user' => $purchase->user->only(['id', 'name', 'email']),
                'event' => $purchase->event?->only(['id', 'name', 'slug']),
                'events' => $purchase->distinctEvents()->map(fn ($e) => $e->only(['id', 'name', 'slug']))->values(),
                'total_amount' => (float) $purchase->total_amount,
                'payment_method' => $purchase->payment_method,
                'status' => $purchase->status,
                'paid_at' => $purchase->paid_at?->toIso8601String(),
                'refunded_at' => $purchase->refunded_at?->toIso8601String(),
                'refund_reason' => $purchase->refund_reason,
                'created_at' => $purchase->created_at->toIso8601String(),
                'tickets' => $purchase->tickets->map(fn ($t) => [
                    'id' => $t->id,
                    'code' => $t->code,
                    'holder_name' => $t->holder_name,
                    'holder_email' => $t->holder_email,
                    'ticket_type' => $t->ticketType?->name,
                    'used_at' => $t->used_at?->toIso8601String(),
                    'cancelled_at' => $t->cancelled_at?->toIso8601String(),
                ])->values(),
            ],
        ]);
    }

    public function refund(Request $request, Purchase $purchase): JsonResponse
    {
        if ($purchase->status !== 'paid') {
            return response()->json([
                'message' => 'Somente compras pagas podem ser reembolsadas.',
            ], 422);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $purchase->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'refund_reason' => $validated['reason'] ?? null,
            ]);

            $purchase->tickets()
                ->whereNull('cancelled_at')
                ->update(['cancelled_at' => now()]);
        });

        $purchase->refresh()->load(['user:id,name,email', 'event:id,name,slug', 'tickets.ticketType.event']);

        return response()->json([
            'message' => 'Compra reembolsada.',
            'data' => [
                'id' => $purchase->id,
                'user' => $purchase->user->only(['id', 'name', 'email']),
                'event' => $purchase->event?->only(['id', 'name', 'slug']),
                'events' => $purchase->distinctEvents()->map(fn ($e) => $e->only(['id', 'name', 'slug']))->values(),
                'total_amount' => (float) $purchase->total_amount,
                'payment_method' => $purchase->payment_method,
                'status' => $purchase->status,
                'paid_at' => $purchase->paid_at?->toIso8601String(),
                'refunded_at' => $purchase->refunded_at?->toIso8601String(),
                'refund_reason' => $purchase->refund_reason,
                'created_at' => $purchase->created_at->toIso8601String(),
                'tickets_count' => $purchase->tickets->count(),
            ],
        ]);
    }
}
