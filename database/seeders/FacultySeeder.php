<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class FacultySeeder extends Seeder
{
    /**
     * Seed the university faculties.
     */
    public function run(): void
    {
        foreach (AcademicData::faculties() as $faculty) {
            Faculty::updateOrCreate(
                ['code' => $faculty['code']],
                [
                    'name' => $faculty['name'],
                    'description' => null,
                ],
            );
        }
    }
}
