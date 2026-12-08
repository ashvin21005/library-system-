<?php

namespace Database\Factories;

use App\Enums\GradeBand;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'subtitle' => null,
            'author' => fake()->name(),
            'isbn' => null,
            'category_id' => Category::factory(),
            'grade_band' => GradeBand::AllLevels,
            'publisher' => null,
            'published_year' => null,
            'cover_path' => null,
            'synopsis' => null,
            'is_featured' => false,
            'archived_at' => null,
        ];
    }
}
