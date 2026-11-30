<?php

namespace Database\Seeders;

use App\Models\Curriculum;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use RuntimeException;

class CurriculumSeeder extends Seeder
{
    /**
     * Seed one active curriculum for every study program with course data.
     */
    public function run(): void
    {
        $studyProgramIds = StudyProgram::query()->pluck('id', 'code');

        foreach (AcademicData::curricula() as $curriculum) {
            $studyProgramId = $studyProgramIds->get($curriculum['study_program_code']);

            if ($studyProgramId === null) {
                throw new RuntimeException(
                    "Study program [{$curriculum['study_program_code']}] was not found while seeding its curriculum.",
                );
            }

            Curriculum::updateOrCreate(
                [
                    'study_program_id' => $studyProgramId,
                    'version' => $curriculum['version'],
                ],
                [
                    'name' => $curriculum['name'],
                    'effective_year' => $curriculum['effective_year'],
                    'description' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
