<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'purchase_id' => Purchase::factory(),
            'ticket_type_id' => TicketType::factory(),
            'holder_name' => fake()->name(),
            'holder_email' => fake()->safeEmail(),
            'holder_cpf' => fake()->optional()->numerify('###########'),
            'code' => strtoupper(Str::random(10)),
            'used_at' => null,
        ];
    }
}
