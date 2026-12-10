<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $events = Event::with('ticketTypes')
            ->orderByDesc('starts_at')
            ->when($request->category, fn ($q) => $q->where('category', $request->category))
            ->get()
            ->map(fn (Event $e) => $this->format($e));

        return response()->json(['data' => $events]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', 'in:show,corporativo,conferencia'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:0'],
            'image_url' => ['nullable', 'string', 'max:2000', 'url'],
            'matterport_url' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:draft,published,live,ended'],
            'ticket_types' => ['nullable', 'array'],
            'ticket_types.*.name' => ['required', 'string', 'max:255'],
            'ticket_types.*.description' => ['nullable', 'string'],
            'ticket_types.*.price' => ['required', 'numeric', 'min:0'],
            'ticket_types.*.quantity_available' => ['required', 'integer', 'min:0'],
        ]);

        $validated['slug'] = Str::slug($validated['name']) . '-' . substr(uniqid(), -4);
        $validated['is_live'] = $validated['status'] === 'live';
        $ticketTypes = $validated['ticket_types'] ?? [];
        unset($validated['ticket_types']);

        $event = Event::create($validated);
        foreach ($ticketTypes as $tt) {
            $event->ticketTypes()->create($tt);
        }
        $event->load('ticketTypes');

        return response()->json(['data' => $this->format($event)], 201);
    }

    public function show(Event $event): JsonResponse
    {
        $event->load('ticketTypes');
        return response()->json(['data' => $this->format($event)]);
    }

    public function manage(Event $event): JsonResponse
    {
        $event->load('ticketTypes');

        $purchasesQuery = $event->allPurchases();
        $purchasesTotal = (clone $purchasesQuery)->count();
        $purchasesPaid = (clone $purchasesQuery)->where('status', 'paid')->count();
        $purchasesPending = (clone $purchasesQuery)->where('status', 'pending')->count();

        $ticketIds = $event->ticketTypes()->pluck('id');
        // Receita do evento = ingressos deste evento em compras pagas
        // (pedidos multi-evento dividem o total entre os eventos).
        $revenuePaid = (float) Ticket::whereIn('ticket_type_id', $ticketIds)
            ->whereNull('cancelled_at')
            ->whereHas('purchase', fn ($q) => $q->where('status', 'paid'))
            ->join('ticket_types', 'tickets.ticket_type_id', '=', 'ticket_types.id')
            ->sum('ticket_types.price');
        $ticketsSold = Ticket::whereIn('ticket_type_id', $ticketIds)->count();
        $ticketsCheckedIn = Ticket::whereIn('ticket_type_id', $ticketIds)
            ->whereNotNull('used_at')
            ->count();

        $purchases = $event->allPurchases()
            ->with(['user:id,name,email', 'tickets'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'user' => $p->user->only(['id', 'name', 'email']),
                'total_amount' => (float) $p->total_amount,
                'status' => $p->status,
                'payment_method' => $p->payment_method,
                'tickets_count' => $p->tickets->count(),
                'created_at' => $p->created_at->toIso8601String(),
                'paid_at' => $p->paid_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                'event' => $this->format($event),
                'metrics' => [
                    'purchases_total' => $purchasesTotal,
                    'purchases_paid' => $purchasesPaid,
                    'purchases_pending' => $purchasesPending,
                    'revenue_paid' => $revenuePaid,
                    'tickets_sold' => $ticketsSold,
                    'tickets_checked_in' => $ticketsCheckedIn,
                ],
                'ticket_types' => $event->ticketTypes->map(fn (TicketType $tt) => [
                    'id' => $tt->id,
                    'name' => $tt->name,
                    'price' => (float) $tt->price,
                    'quantity_available' => $tt->quantity_available,
                    'sold_count' => $tt->sold_count,
                ]),
                'purchases' => $purchases,
            ],
        ]);
    }

    public function update(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['sometimes', 'in:show,corporativo,conferencia'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['sometimes', 'date'],
            'capacity' => ['sometimes', 'integer', 'min:0'],
            'image_url' => ['nullable', 'string', 'max:2000', 'url'],
            'matterport_url' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'in:draft,published,live,ended'],
            'ticket_types' => ['sometimes', 'array'],
            'ticket_types.*.id' => ['nullable', 'integer', 'exists:ticket_types,id'],
            'ticket_types.*.name' => ['required', 'string', 'max:255'],
            'ticket_types.*.description' => ['nullable', 'string'],
            'ticket_types.*.price' => ['required', 'numeric', 'min:0'],
            'ticket_types.*.quantity_available' => ['required', 'integer', 'min:0'],
        ]);

        if (isset($validated['status'])) {
            $validated['is_live'] = $validated['status'] === 'live';
        }

        $ticketTypes = $validated['ticket_types'] ?? null;
        unset($validated['ticket_types']);

        $event->update($validated);

        if (is_array($ticketTypes)) {
            $keptIds = [];

            foreach ($ticketTypes as $tt) {
                $payload = [
                    'name' => $tt['name'],
                    'description' => $tt['description'] ?? null,
                    'price' => $tt['price'],
                    'quantity_available' => $tt['quantity_available'],
                ];

                if (! empty($tt['id'])) {
                    $type = $event->ticketTypes()->whereKey($tt['id'])->first();
                    if (! $type) {
                        return response()->json(['message' => 'Tipo de ingresso inválido para este evento.'], 422);
                    }
                    $type->update($payload);
                    $keptIds[] = $type->id;
                    continue;
                }

                $created = $event->ticketTypes()->create($payload);
                $keptIds[] = $created->id;
            }

            $toRemove = $event->ticketTypes()->whereNotIn('id', $keptIds)->get();
            foreach ($toRemove as $type) {
                if ($type->tickets()->exists()) {
                    return response()->json(['message' => 'Não é possível remover tipo de ingresso com vendas.'], 422);
                }
                $type->delete();
            }
        }

        $event->load('ticketTypes');

        return response()->json(['data' => $this->format($event)]);
    }

    public function destroy(Event $event): JsonResponse
    {
        if ($event->allPurchases()->exists()) {
            return response()->json(['message' => 'Não é possível excluir evento com compras.'], 422);
        }
        $event->delete();
        return response()->json(null, 204);
    }

    private function format(Event $event): array
    {
        return [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'description' => $event->description,
            'category' => $event->category,
            'starts_at' => $event->starts_at->toIso8601String(),
            'ends_at' => $event->ends_at->toIso8601String(),
            'capacity' => $event->capacity,
            'image_url' => $event->image_url,
            'matterport_url' => $event->matterport_url,
            'is_live' => $event->is_live,
            'status' => $event->status,
            'ticket_types' => $event->ticketTypes->map(fn (TicketType $tt) => [
                'id' => $tt->id,
                'name' => $tt->name,
                'description' => $tt->description,
                'price' => (float) $tt->price,
                'quantity_available' => $tt->quantity_available,
                'sold_count' => $tt->sold_count,
            ]),
        ];
    }
}
