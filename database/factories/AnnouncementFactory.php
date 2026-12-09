<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'slug' => fake()->unique()->slug(),
            'body' => fake()->paragraphs(2, true),
            'type' => 'announcement',
            'event_date' => null,
            'published_at' => now()->subDay(),
            'created_by' => User::factory(),
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (): array => ['published_at' => null]);
    }

    public function event(): static
    {
        return $this->state(fn (): array => [
            'type' => 'event',
            'event_date' => today()->addDays(7)->toDateString(),
        ]);
    }
}
