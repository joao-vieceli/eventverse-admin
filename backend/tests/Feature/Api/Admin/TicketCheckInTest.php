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

class TicketCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        $event = Event::factory()->published()->create();
        $type = TicketType::factory()->for($event)->create(['name' => 'Pista']);
        $purchase = Purchase::factory()->for($event)->create(['status' => 'paid']);

        return Ticket::factory()->for($purchase)->for($type, 'ticketType')->create(array_merge([
            'code' => 'ABC123XYZ0',
            'holder_name' => 'Maria Silva',
            'holder_email' => 'maria@example.com',
            'used_at' => null,
        ], $overrides));
    }

    public function test_admin_can_lookup_ticket_by_code(): void
    {
        $this->actingAsAdmin();
        $ticket = $this->makeTicket();

        $response = $this->getJson('/api/admin/tickets/lookup?code=ABC123XYZ0');

        $response->assertOk()
            ->assertJsonPath('data.code', 'ABC123XYZ0')
            ->assertJsonPath('data.holder_name', 'Maria Silva')
            ->assertJsonPath('data.checked_in', false)
            ->assertJsonStructure(['data' => [
                'id', 'code', 'holder_name', 'holder_email', 'ticket_type', 'event', 'checked_in', 'used_at',
            ]]);

        $this->assertNull($ticket->fresh()->used_at);
    }

    public function test_lookup_is_case_insensitive(): void
    {
        $this->actingAsAdmin();
        $this->makeTicket(['code' => 'ABC123XYZ0']);

        $response = $this->getJson('/api/admin/tickets/lookup?code=abc123xyz0');

        $response->assertOk()
            ->assertJsonPath('data.code', 'ABC123XYZ0');
    }

    public function test_lookup_returns_404_for_unknown_code(): void
    {
        $this->actingAsAdmin();

        $response = $this->getJson('/api/admin/tickets/lookup?code=NOTEXIST01');

        $response->assertNotFound()
            ->assertJsonPath('message', 'Ingresso não encontrado.');
    }

    public function test_admin_can_check_in_ticket(): void
    {
        $this->actingAsAdmin();
        $ticket = $this->makeTicket();

        $response = $this->postJson('/api/admin/tickets/check-in', [
            'code' => 'ABC123XYZ0',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.code', 'ABC123XYZ0')
            ->assertJsonPath('data.checked_in', true)
            ->assertJsonPath('message', 'Check-in realizado com sucesso.');

        $this->assertNotNull($ticket->fresh()->used_at);
    }

    public function test_cannot_check_in_already_used_ticket(): void
    {
        $this->actingAsAdmin();
        $this->makeTicket(['used_at' => now()->subHour()]);

        $response = $this->postJson('/api/admin/tickets/check-in', [
            'code' => 'ABC123XYZ0',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Ingresso já utilizado.');
    }

    public function test_cannot_check_in_unpaid_ticket(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create();
        $type = TicketType::factory()->for($event)->create();
        $purchase = Purchase::factory()->for($event)->pending()->create();
        Ticket::factory()->for($purchase)->for($type, 'ticketType')->create([
            'code' => 'PENDING001',
        ]);

        $response = $this->postJson('/api/admin/tickets/check-in', [
            'code' => 'PENDING001',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Compra do ingresso não está paga.');
    }

    public function test_check_in_requires_code(): void
    {
        $this->actingAsAdmin();

        $response = $this->postJson('/api/admin/tickets/check-in', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_non_admin_cannot_check_in(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->makeTicket();

        $response = $this->postJson('/api/admin/tickets/check-in', [
            'code' => 'ABC123XYZ0',
        ]);

        $response->assertForbidden();
    }

    public function test_guest_cannot_lookup_ticket(): void
    {
        $this->makeTicket();

        $response = $this->getJson('/api/admin/tickets/lookup?code=ABC123XYZ0');

        $response->assertUnauthorized();
    }
}
