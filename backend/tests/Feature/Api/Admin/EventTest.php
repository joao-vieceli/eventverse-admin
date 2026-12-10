<?php

namespace Tests\Feature\Api\Admin;

use App\Models\Event;
use App\Models\Purchase;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_can_list_all_events(): void
    {
        $this->actingAsAdmin();
        Event::factory()->published()->create();
        Event::factory()->draft()->create();

        $response = $this->getJson('/api/admin/events');

        $response->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_non_admin_cannot_list_admin_events(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/admin/events');

        $response->assertForbidden();
    }

    public function test_admin_can_create_event_with_ticket_types(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/api/admin/events', [
            'name' => 'Novo Festival',
            'description' => 'Descrição do evento',
            'category' => 'show',
            'starts_at' => now()->addDays(10)->toIso8601String(),
            'ends_at' => now()->addDays(11)->toIso8601String(),
            'capacity' => 1000,
            'status' => 'published',
            'ticket_types' => [
                [
                    'name' => 'Pista',
                    'price' => 150.00,
                    'quantity_available' => 500,
                ],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Novo Festival')
            ->assertJsonCount(1, 'data.ticket_types');

        $this->assertDatabaseHas('events', ['name' => 'Novo Festival']);
        $this->assertDatabaseHas('ticket_types', ['name' => 'Pista']);
    }

    public function test_admin_can_show_event(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create();

        $response = $this->getJson("/api/admin/events/{$event->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $event->id);
    }

    public function test_admin_can_update_event(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create(['name' => 'Old Name']);

        $response = $this->putJson("/api/admin/events/{$event->id}", [
            'name' => 'Updated Name',
            'status' => 'live',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.is_live', true);
    }

    public function test_admin_can_sync_ticket_types_on_update(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create();
        $existing = TicketType::factory()->for($event)->create([
            'name' => 'Pista',
            'price' => 100,
            'quantity_available' => 200,
        ]);
        TicketType::factory()->for($event)->create([
            'name' => 'Remover',
            'price' => 50,
            'quantity_available' => 100,
        ]);

        $response = $this->putJson("/api/admin/events/{$event->id}", [
            'ticket_types' => [
                [
                    'id' => $existing->id,
                    'name' => 'Pista VIP',
                    'price' => 180.00,
                    'quantity_available' => 150,
                ],
                [
                    'name' => 'Camarote',
                    'price' => 320.00,
                    'quantity_available' => 40,
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'data.ticket_types')
            ->assertJsonPath('data.ticket_types.0.name', 'Pista VIP')
            ->assertJsonPath('data.ticket_types.0.price', 180)
            ->assertJsonPath('data.ticket_types.1.name', 'Camarote');

        $this->assertDatabaseHas('ticket_types', [
            'id' => $existing->id,
            'name' => 'Pista VIP',
            'quantity_available' => 150,
        ]);
        $this->assertDatabaseHas('ticket_types', [
            'event_id' => $event->id,
            'name' => 'Camarote',
        ]);
        $this->assertDatabaseMissing('ticket_types', [
            'event_id' => $event->id,
            'name' => 'Remover',
        ]);
    }

    public function test_admin_cannot_remove_ticket_type_with_sold_tickets(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create();
        $type = TicketType::factory()->for($event)->create(['name' => 'Pista']);
        $purchase = Purchase::factory()->for($event)->create();
        \App\Models\Ticket::factory()->for($purchase)->for($type, 'ticketType')->create();

        $response = $this->putJson("/api/admin/events/{$event->id}", [
            'ticket_types' => [
                [
                    'name' => 'Novo Tipo',
                    'price' => 99,
                    'quantity_available' => 10,
                ],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Não é possível remover tipo de ingresso com vendas.');

        $this->assertDatabaseHas('ticket_types', ['id' => $type->id, 'name' => 'Pista']);
    }

    public function test_admin_can_delete_event_without_purchases(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->draft()->create();

        $response = $this->deleteJson("/api/admin/events/{$event->id}");

        $response->assertNoContent();
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_admin_cannot_delete_event_with_purchases(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create();
        Purchase::factory()->for($event)->create();

        $response = $this->deleteJson("/api/admin/events/{$event->id}");

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Não é possível excluir evento com compras.');
    }

    public function test_admin_can_filter_events_by_category(): void
    {
        $this->actingAsAdmin();
        Event::factory()->published()->create(['category' => 'show']);
        Event::factory()->published()->create(['category' => 'conferencia']);

        $response = $this->getJson('/api/admin/events?category=show');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.category', 'show');
    }
}
