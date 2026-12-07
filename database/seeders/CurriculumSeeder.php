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
        $studyPrograms = StudyProgram::query()->get()->keyBy('code');

        foreach (AcademicData::curricula() as $curriculum) {
            $studyProgram = $studyPrograms->get($curriculum['study_program_code']);

            if ($studyProgram === null) {
                throw new RuntimeException(
                    "Study program [{$curriculum['study_program_code']}] was not found while seeding its curriculum.",
                );
            }

            Curriculum::updateOrCreate(
                [
                    'study_program_id' => $studyProgram->id,
                    'version' => $curriculum['version'],
                ],
                [
                    'name' => 'Kurikulum '.$studyProgram->name,
                    'effective_year' => null,
                    'description' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
