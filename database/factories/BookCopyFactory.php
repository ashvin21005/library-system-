<?php

namespace Database\Factories;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'shelf_id' => null,
            'accession_number' => fake()->unique()->numerify('ACC-######'),
            'status' => CopyStatus::Available,
            'condition_notes' => null,
            'acquired_at' => today()->toDateString(),
        ];
    }
}
