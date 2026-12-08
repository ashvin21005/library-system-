<?php

namespace Database\Factories;

use App\Enums\BorrowerType;
use App\Models\Borrower;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Borrower>
 */
class BorrowerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'borrower_no' => fake()->unique()->numerify('STU-#####'),
            'type' => BorrowerType::Student,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'grade_level' => 'Grade 1',
            'section' => null,
            'department' => null,
            'contact_info' => null,
            'is_active' => true,
        ];
    }
}
