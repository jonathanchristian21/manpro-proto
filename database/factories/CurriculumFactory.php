<?php

namespace Database\Factories;

use App\Models\Curriculum;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Curriculum>
 */
class CurriculumFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $effectiveYear = fake()->numberBetween(2000, 2030);

        return [
            'study_program_id' => StudyProgram::factory(),
            'name' => 'Curriculum '.$effectiveYear,
            'version' => fake()->unique()->numerify('####'),
            'effective_year' => $effectiveYear,
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the curriculum is a historical version.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
