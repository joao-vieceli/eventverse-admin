<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Purchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $event = $this->resolveEvent($request);
        $query = $this->filteredPurchases($request, $event);

        $paid = (clone $query)->where('status', 'paid');
        $pending = (clone $query)->where('status', 'pending');
        $refunded = (clone $query)->where('status', 'refunded');

        $byMethod = (clone $paid)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(total_amount) as amount'))
            ->groupBy('payment_method')
            ->get()
            ->keyBy('payment_method');

        $methods = [];
        foreach (['pix', 'card'] as $method) {
            $row = $byMethod->get($method);
            $methods[$method] = [
                'count' => (int) ($row->count ?? 0),
                'amount' => (float) ($row->amount ?? 0),
            ];
        }

        return response()->json([
            'data' => [
                'scope' => $event ? 'event' : 'platform',
                'event' => $event ? $event->only(['id', 'name', 'slug']) : null,
                'period' => [
                    'from' => $request->query('from'),
                    'to' => $request->query('to'),
                ],
                'purchases' => [
                    'total' => (clone $query)->count(),
                    'paid' => (clone $paid)->count(),
                    'pending' => (clone $pending)->count(),
                    'refunded' => (clone $refunded)->count(),
                ],
                'revenue' => [
                    'paid_total' => (float) (clone $paid)->sum('total_amount'),
                    'pending_total' => (float) (clone $pending)->sum('total_amount'),
                    'refunded_total' => (float) (clone $refunded)->sum('total_amount'),
                ],
                'by_payment_method' => $methods,
            ],
        ]);
    }

    public function movements(Request $request): JsonResponse
    {
        $event = $this->resolveEvent($request);

        $movements = $this->filteredPurchases($request, $event)
            ->with(['user:id,name,email', 'event:id,name,slug', 'tickets.ticketType.event'])
            ->when($request->status, fn (Builder $q) => $q->where('status', $request->status))
            ->when($request->payment_method, fn (Builder $q) => $q->where('payment_method', $request->payment_method))
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Purchase $p) => $this->movementPayload($p));

        return response()->json(['data' => $movements]);
    }

    public function export(Request $request): Response
    {
        $event = $this->resolveEvent($request);

        $purchases = $this->filteredPurchases($request, $event)
            ->with(['user:id,name,email', 'event:id,name,slug', 'tickets.ticketType.event'])
            ->when($request->status, fn (Builder $q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->get();

        $filename = $event
            ? "finance-event-{$event->id}.csv"
            : 'finance-platform.csv';

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['id', 'cliente', 'email', 'evento', 'valor', 'metodo', 'status', 'criado_em']);

        foreach ($purchases as $p) {
            fputcsv($handle, [
                $p->id,
                $p->user->name,
                $p->user->email,
                $p->distinctEvents()->pluck('name')->implode(' + ') ?: ($p->event->name ?? ''),
                $p->total_amount,
                $p->payment_method,
                $p->status,
                $p->created_at?->toIso8601String(),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function resolveEvent(Request $request): ?Event
    {
        if (! $request->filled('event_id')) {
            return null;
        }

        return Event::findOrFail($request->integer('event_id'));
    }

    private function filteredPurchases(Request $request, ?Event $event): Builder
    {
        return Purchase::query()
            ->when($event, fn (Builder $q) => $q->where(fn (Builder $w) => $w->where('purchases.event_id', $event->id)
                ->orWhereHas('tickets.ticketType', fn ($tt) => $tt->where('event_id', $event->id))))
            ->when($request->filled('from'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->query('to')));
    }

    private function movementPayload(Purchase $p): array
    {
        return [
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
        ];
    }
}
