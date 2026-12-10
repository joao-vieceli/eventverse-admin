<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(3, true);

        return [
            'name' => ucfirst($name),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(['show', 'corporativo', 'conferencia']),
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(8),
            'capacity' => fake()->numberBetween(50, 5000),
            'image_url' => null,
            'matterport_url' => null,
            'is_live' => false,
            'status' => 'draft',
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => 'published',
            'is_live' => false,
        ]);
    }

    public function live(): static
    {
        return $this->state(fn () => [
            'status' => 'live',
            'is_live' => true,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => 'draft',
            'is_live' => false,
        ]);
    }
}
