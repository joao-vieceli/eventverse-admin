<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketType>
 */
class TicketTypeFactory extends Factory
{
    protected $model = TicketType::class;

    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'name' => fake()->randomElement(['Pista', 'VIP', 'Camarote', 'Meia']),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 50, 500),
            'quantity_available' => fake()->numberBetween(10, 200),
        ];
    }
}
