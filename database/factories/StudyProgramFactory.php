<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyProgram>
 */
class StudyProgramFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'faculty_id' => Faculty::factory(),
            'code' => strtoupper(fake()->unique()->bothify('PRG-###')),
            'name' => fake()->words(3, true),
            'degree_level' => 'S1',
            'description' => fake()->sentence(),
            'is_active' => true,
            'is_survey_supported' => false,
        ];
    }

    /**
     * Indicate that the study program is currently inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Indicate that the study program has survey respondents.
     */
    public function surveySupported(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_survey_supported' => true,
        ]);
    }
}
