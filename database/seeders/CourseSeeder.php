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
                    'is_placeholder' => $this->isPlaceholderCourse($course['name']),
                ],
            );
        }
    }

    /**
     * Determine whether a curriculum entry represents a slot rather than a real course.
     */
    private function isPlaceholderCourse(string $name): bool
    {
        if (preg_match('/\b(leap|minor|sertifikasi|elective|elektif|pilihan|konsentrasi)\b/i', $name)) {
            return true;
        }

        if (preg_match('/^(mk|mku|mata kuliah|paket pilihan)\b/i', $name)) {
            return true;
        }

        return str_contains(mb_strtolower($name), 'leadership enhancement');
    }
}
