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

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_purchases(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Purchase::factory()->count(2)->create();

        $response = $this->getJson('/api/admin/purchases');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'user', 'event', 'total_amount', 'status']]]);
    }

    public function test_admin_can_filter_purchases_by_event(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $eventA = Event::factory()->published()->create();
        $eventB = Event::factory()->published()->create();
        Purchase::factory()->for($eventA)->create();
        Purchase::factory()->for($eventB)->create();

        $response = $this->getJson("/api/admin/purchases?event_id={$eventA->id}");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event.id', $eventA->id);
    }

    public function test_admin_can_filter_multi_event_purchase_by_one_of_its_events(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $eventA = Event::factory()->published()->create();
        $eventB = Event::factory()->published()->create();
        $typeA = TicketType::factory()->for($eventA)->create();
        $typeB = TicketType::factory()->for($eventB)->create();
        $purchase = Purchase::factory()->create(['event_id' => null]);
        Ticket::factory()->for($purchase)->for($typeA)->create();
        Ticket::factory()->for($purchase)->for($typeB)->create();

        $data = $this->getJson("/api/admin/purchases?event_id={$eventB->id}")
            ->assertOk()
            ->json('data');

        $this->assertCount(1, $data);
        $this->assertCount(2, $data[0]['events']);
    }

    public function test_admin_can_filter_purchases_by_status(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        Purchase::factory()->create(['status' => 'paid']);
        Purchase::factory()->pending()->create();

        $response = $this->getJson('/api/admin/purchases?status=paid');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'paid');
    }

    public function test_non_admin_cannot_list_purchases(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/admin/purchases');

        $response->assertForbidden();
    }
}
