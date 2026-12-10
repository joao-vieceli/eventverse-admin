<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    protected $model = Purchase::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'event_id' => Event::factory()->published(),
            'total_amount' => fake()->randomFloat(2, 50, 1000),
            'payment_method' => fake()->randomElement(['pix', 'card']),
            'status' => 'paid',
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => 'pending',
            'paid_at' => null,
        ]);
    }

    public function refunded(): static
    {
        return $this->state(fn () => [
            'status' => 'refunded',
            'paid_at' => now()->subDay(),
            'refunded_at' => now(),
            'refund_reason' => 'Test refund',
        ]);
    }
}
