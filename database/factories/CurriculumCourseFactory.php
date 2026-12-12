<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurriculumCourse>
 */
class CurriculumCourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curriculum_id' => Curriculum::factory(),
            'course_id' => Course::factory(),
            'recommended_semester' => fake()->numberBetween(1, 8),
            'slot' => 1,
            'course_category' => 'mandatory',
            'notes' => null,
        ];
    }

    /**
     * Indicate that the course is an elective within the curriculum.
     */
    public function elective(): static
    {
        return $this->state(fn (array $attributes) => [
            'course_category' => 'elective',
        ]);
    }
}
