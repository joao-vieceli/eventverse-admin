<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Event;
use App\Models\Purchase;
use App\Models\Ticket;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventManageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_get_event_manage_payload(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $buyer = User::factory()->create(['name' => 'Maria Compradora', 'email' => 'maria@example.com']);
        $event = Event::factory()->published()->create([
            'name' => 'Festival Hub',
            'capacity' => 1000,
        ]);
        $otherEvent = Event::factory()->published()->create();

        $type = TicketType::factory()->for($event)->create([
            'name' => 'Pista',
            'price' => 150,
            'quantity_available' => 500,
        ]);
        TicketType::factory()->for($otherEvent)->create(['name' => 'Outro']);

        $paid = Purchase::factory()->for($event)->for($buyer)->create([
            'status' => 'paid',
            'total_amount' => 300,
            'payment_method' => 'pix',
        ]);
        Purchase::factory()->for($event)->for($buyer)->pending()->create([
            'total_amount' => 150,
        ]);
        Purchase::factory()->for($otherEvent)->for($buyer)->create([
            'status' => 'paid',
            'total_amount' => 999,
        ]);

        Ticket::factory()->for($paid)->for($type, 'ticketType')->create(['used_at' => null]);
        Ticket::factory()->for($paid)->for($type, 'ticketType')->create(['used_at' => now()]);

        $response = $this->getJson("/api/admin/events/{$event->id}/manage");

        $response->assertOk()
            ->assertJsonPath('data.event.id', $event->id)
            ->assertJsonPath('data.event.name', 'Festival Hub')
            ->assertJsonPath('data.event.capacity', 1000)
            ->assertJsonPath('data.metrics.purchases_total', 2)
            ->assertJsonPath('data.metrics.purchases_paid', 1)
            ->assertJsonPath('data.metrics.purchases_pending', 1)
            ->assertJsonPath('data.metrics.revenue_paid', 300)
            ->assertJsonPath('data.metrics.tickets_sold', 2)
            ->assertJsonPath('data.metrics.tickets_checked_in', 1)
            ->assertJsonCount(1, 'data.ticket_types')
            ->assertJsonPath('data.ticket_types.0.name', 'Pista')
            ->assertJsonPath('data.ticket_types.0.sold_count', 2)
            ->assertJsonCount(2, 'data.purchases')
            ->assertJsonStructure([
                'data' => [
                    'event' => ['id', 'name', 'slug', 'status', 'starts_at', 'ends_at', 'capacity'],
                    'metrics' => [
                        'purchases_total',
                        'purchases_paid',
                        'purchases_pending',
                        'revenue_paid',
                        'tickets_sold',
                        'tickets_checked_in',
                    ],
                    'ticket_types' => [['id', 'name', 'price', 'quantity_available', 'sold_count']],
                    'purchases' => [[
                        'id',
                        'user' => ['id', 'name', 'email'],
                        'total_amount',
                        'status',
                        'payment_method',
                        'tickets_count',
                        'created_at',
                    ]],
                ],
            ]);

        $purchaseIds = collect($response->json('data.purchases'))->pluck('id');
        $this->assertTrue($purchaseIds->contains($paid->id));
        $this->assertFalse($purchaseIds->contains(
            Purchase::where('event_id', $otherEvent->id)->value('id')
        ));
    }

    public function test_non_admin_cannot_get_event_manage(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $event = Event::factory()->published()->create();

        $response = $this->getJson("/api/admin/events/{$event->id}/manage");

        $response->assertForbidden();
    }

    public function test_guest_cannot_get_event_manage(): void
    {
        $event = Event::factory()->published()->create();

        $response = $this->getJson("/api/admin/events/{$event->id}/manage");

        $response->assertUnauthorized();
    }

    public function test_manage_returns_404_for_missing_event(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson('/api/admin/events/99999/manage');

        $response->assertNotFound();
    }
}
