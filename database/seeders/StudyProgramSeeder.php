<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use RuntimeException;

class StudyProgramSeeder extends Seeder
{
    /**
     * Seed the study programs for every faculty.
     */
    public function run(): void
    {
        $facultyIds = Faculty::query()->pluck('id', 'code');

        foreach (AcademicData::studyPrograms() as $studyProgram) {
            $facultyId = $facultyIds->get($studyProgram['faculty_code']);

            if ($facultyId === null) {
                throw new RuntimeException(
                    "Faculty [{$studyProgram['faculty_code']}] was not found while seeding study program [{$studyProgram['code']}].",
                );
            }

            StudyProgram::updateOrCreate(
                ['code' => $studyProgram['code']],
                [
                    'faculty_id' => $facultyId,
                    'name' => $studyProgram['name'],
                    'degree_level' => $studyProgram['degree_level'],
                    'description' => null,
                    'is_active' => true,
                    'is_survey_supported' => $studyProgram['is_survey_supported'],
                ],
            );
        }
    }
}
