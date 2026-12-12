<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * Seed the shared course catalog.
     */
    public function run(): void
    {
        foreach (AcademicData::courses() as $course) {
            Course::updateOrCreate(
                ['code' => $course['code']],
                [
                    'name' => $course['name'],
                    'description' => null,
                    'is_active' => true,
                    'is_placeholder' => AcademicData::isPlaceholderCourse($course['name']),
                ],
            );
        }
    }
}
