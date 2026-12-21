<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            FacultySeeder::class,
            StudyProgramSeeder::class,
            CourseSeeder::class,
            CurriculumSeeder::class,
            CurriculumCourseSeeder::class,
        ]);
    }
}
