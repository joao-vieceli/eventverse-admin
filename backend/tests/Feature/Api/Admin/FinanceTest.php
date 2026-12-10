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

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): User
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        return $admin;
    }

    public function test_admin_can_get_platform_finance_summary(): void
    {
        $this->actingAsAdmin();

        Purchase::factory()->create(['total_amount' => 100, 'status' => 'paid', 'payment_method' => 'pix']);
        Purchase::factory()->create(['total_amount' => 50, 'status' => 'paid', 'payment_method' => 'card']);
        Purchase::factory()->pending()->create(['total_amount' => 80]);
        Purchase::factory()->refunded()->create(['total_amount' => 40]);

        $response = $this->getJson('/api/admin/finance/summary');

        $response->assertOk()
            ->assertJsonPath('data.scope', 'platform')
            ->assertJsonPath('data.event', null)
            ->assertJsonPath('data.purchases.total', 4)
            ->assertJsonPath('data.purchases.paid', 2)
            ->assertJsonPath('data.purchases.pending', 1)
            ->assertJsonPath('data.purchases.refunded', 1)
            ->assertJsonPath('data.revenue.paid_total', 150)
            ->assertJsonPath('data.revenue.pending_total', 80)
            ->assertJsonPath('data.revenue.refunded_total', 40)
            ->assertJsonPath('data.by_payment_method.pix.amount', 100)
            ->assertJsonPath('data.by_payment_method.card.amount', 50);
    }

    public function test_admin_can_get_event_finance_summary(): void
    {
        $this->actingAsAdmin();
        $eventA = Event::factory()->published()->create();
        $eventB = Event::factory()->published()->create();

        Purchase::factory()->for($eventA)->create(['total_amount' => 200, 'status' => 'paid']);
        Purchase::factory()->for($eventB)->create(['total_amount' => 999, 'status' => 'paid']);

        $response = $this->getJson("/api/admin/finance/summary?event_id={$eventA->id}");

        $response->assertOk()
            ->assertJsonPath('data.scope', 'event')
            ->assertJsonPath('data.event.id', $eventA->id)
            ->assertJsonPath('data.purchases.total', 1)
            ->assertJsonPath('data.revenue.paid_total', 200);
    }

    public function test_finance_summary_filters_by_period(): void
    {
        $this->actingAsAdmin();

        Purchase::factory()->create([
            'total_amount' => 100,
            'status' => 'paid',
            'created_at' => now()->subDays(10),
            'paid_at' => now()->subDays(10),
        ]);
        Purchase::factory()->create([
            'total_amount' => 50,
            'status' => 'paid',
            'created_at' => now()->subDay(),
            'paid_at' => now()->subDay(),
        ]);

        $from = now()->subDays(3)->toDateString();
        $to = now()->toDateString();

        $response = $this->getJson("/api/admin/finance/summary?from={$from}&to={$to}");

        $response->assertOk()
            ->assertJsonPath('data.purchases.paid', 1)
            ->assertJsonPath('data.revenue.paid_total', 50);
    }

    public function test_admin_can_list_finance_movements_platform_and_event(): void
    {
        $this->actingAsAdmin();
        $eventA = Event::factory()->published()->create();
        $eventB = Event::factory()->published()->create();
        Purchase::factory()->for($eventA)->create(['status' => 'paid']);
        Purchase::factory()->for($eventB)->create(['status' => 'paid']);

        $platform = $this->getJson('/api/admin/finance/movements');
        $platform->assertOk()->assertJsonCount(2, 'data');

        $event = $this->getJson("/api/admin/finance/movements?event_id={$eventA->id}");
        $event->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event.id', $eventA->id)
            ->assertJsonStructure(['data' => [[
                'id', 'user', 'event', 'total_amount', 'payment_method', 'status', 'created_at', 'tickets_count',
            ]]]);
    }

    public function test_admin_can_show_purchase_detail(): void
    {
        $this->actingAsAdmin();
        $purchase = Purchase::factory()->create(['status' => 'paid', 'total_amount' => 120]);
        $type = TicketType::factory()->for($purchase->event)->create(['price' => 60]);
        Ticket::factory()->count(2)->create([
            'purchase_id' => $purchase->id,
            'ticket_type_id' => $type->id,
        ]);

        $response = $this->getJson("/api/admin/purchases/{$purchase->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $purchase->id)
            ->assertJsonPath('data.total_amount', 120)
            ->assertJsonCount(2, 'data.tickets')
            ->assertJsonStructure(['data' => [
                'id', 'user', 'event', 'total_amount', 'payment_method', 'status',
                'paid_at', 'refunded_at', 'refund_reason', 'created_at', 'tickets',
            ]]);
    }

    public function test_admin_can_refund_paid_purchase(): void
    {
        $this->actingAsAdmin();
        $event = Event::factory()->published()->create();
        $type = TicketType::factory()->for($event)->create(['quantity_available' => 10]);
        $purchase = Purchase::factory()->for($event)->create(['status' => 'paid', 'total_amount' => 100]);
        Ticket::factory()->count(2)->create([
            'purchase_id' => $purchase->id,
            'ticket_type_id' => $type->id,
        ]);

        $this->assertSame(2, $type->fresh()->sold_count);

        $response = $this->postJson("/api/admin/purchases/{$purchase->id}/refund", [
            'reason' => 'Cliente solicitou cancelamento',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.status', 'refunded')
            ->assertJsonPath('data.refund_reason', 'Cliente solicitou cancelamento')
            ->assertJsonPath('message', 'Compra reembolsada.');

        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->id,
            'status' => 'refunded',
        ]);
        $this->assertNotNull($purchase->fresh()->refunded_at);
        $this->assertSame(2, Ticket::where('purchase_id', $purchase->id)->whereNotNull('cancelled_at')->count());
        $this->assertSame(0, $type->fresh()->sold_count);
    }

    public function test_cannot_refund_pending_or_already_refunded_purchase(): void
    {
        $this->actingAsAdmin();
        $pending = Purchase::factory()->pending()->create();
        $refunded = Purchase::factory()->refunded()->create();

        $this->postJson("/api/admin/purchases/{$pending->id}/refund")
            ->assertStatus(422);

        $this->postJson("/api/admin/purchases/{$refunded->id}/refund")
            ->assertStatus(422);
    }

    public function test_finance_export_csv(): void
    {
        $this->actingAsAdmin();
        Purchase::factory()->create(['status' => 'paid', 'total_amount' => 75.5]);

        $response = $this->get('/api/admin/finance/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('id,cliente,email,evento,valor,metodo,status,criado_em', $response->getContent());
        $this->assertStringContainsString('75.5', $response->getContent());
    }

    public function test_non_admin_cannot_access_finance(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/admin/finance/summary')->assertForbidden();
        $this->getJson('/api/admin/finance/movements')->assertForbidden();
        $this->get('/api/admin/finance/export')->assertForbidden();
    }

    public function test_guest_cannot_access_finance(): void
    {
        $this->getJson('/api/admin/finance/summary')->assertUnauthorized();
    }
}
