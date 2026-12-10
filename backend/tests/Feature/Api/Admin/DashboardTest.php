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

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_get_dashboard_metrics(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        Event::factory()->published()->create();
        Event::factory()->create(['status' => 'live', 'is_live' => true]);
        Event::factory()->draft()->create();
        User::factory()->count(3)->create();

        $buyer = User::factory()->create();
        $event = Event::factory()->published()->create();
        $type = TicketType::factory()->for($event)->create();
        $paid = Purchase::factory()->for($event)->for($buyer)->create([
            'status' => 'paid',
            'total_amount' => 250.50,
        ]);
        Purchase::factory()->for($event)->for($buyer)->pending()->create(['total_amount' => 100]);
        Ticket::factory()->for($paid)->for($type, 'ticketType')->create(['used_at' => null]);
        Ticket::factory()->for($paid)->for($type, 'ticketType')->create(['used_at' => now()]);

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertOk()
            ->assertJsonPath('data.events.total', 4)
            ->assertJsonPath('data.events.published', 2)
            ->assertJsonPath('data.events.live', 1)
            ->assertJsonPath('data.users.total', 5)
            ->assertJsonPath('data.purchases.total', 2)
            ->assertJsonPath('data.purchases.paid', 1)
            ->assertJsonPath('data.purchases.pending', 1)
            ->assertJsonPath('data.revenue.paid_total', 250.5)
            ->assertJsonPath('data.tickets.total', 2)
            ->assertJsonPath('data.tickets.checked_in', 1);
    }

    public function test_non_admin_cannot_get_dashboard(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/admin/dashboard');

        $response->assertForbidden();
    }

    public function test_guest_cannot_get_dashboard(): void
    {
        $response = $this->getJson('/api/admin/dashboard');

        $response->assertUnauthorized();
    }
}
