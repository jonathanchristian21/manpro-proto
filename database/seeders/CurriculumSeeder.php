<?php

namespace Database\Seeders;

use App\Models\Curriculum;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use RuntimeException;

class CurriculumSeeder extends Seeder
{
    /**
     * @var array<int, array{study_program_code: string, version: string}>
     */
    private const CURRICULA = [
        ['study_program_code' => 'CE', 'version' => '2024'],
        ['study_program_code' => 'AR', 'version' => '2024'],
        ['study_program_code' => 'ASHRE', 'version' => '2024'],
        ['study_program_code' => 'EE', 'version' => '2024'],
        ['study_program_code' => 'IOT', 'version' => '2024'],
        ['study_program_code' => 'SMED', 'version' => '2024'],
        ['study_program_code' => 'AUTO', 'version' => '2024'],
        ['study_program_code' => 'IE', 'version' => '2024'],
        ['study_program_code' => 'GLSC', 'version' => '2024'],
        ['study_program_code' => 'IBE', 'version' => '2024'],
        ['study_program_code' => 'INF', 'version' => '2024'],
        ['study_program_code' => 'BIS', 'version' => '2024'],
        ['study_program_code' => 'DSA', 'version' => '2024'],
        ['study_program_code' => 'FT', 'version' => '2024'],
        ['study_program_code' => 'AI', 'version' => '2024'],
        ['study_program_code' => 'CT', 'version' => '2024'],
        ['study_program_code' => 'HM', 'version' => '2024'],
        ['study_program_code' => 'FI', 'version' => '2024'],
        ['study_program_code' => 'BDM', 'version' => '2024'],
        ['study_program_code' => 'BM', 'version' => '2024'],
        ['study_program_code' => 'CBM', 'version' => '2024'],
        ['study_program_code' => 'BA', 'version' => '2024'],
        ['study_program_code' => 'TA', 'version' => '2024'],
        ['study_program_code' => 'RBM', 'version' => '2024'],
        ['study_program_code' => 'DBT', 'version' => '2024'],
        ['study_program_code' => 'IBA', 'version' => '2024'],
        ['study_program_code' => 'ITF', 'version' => '2024'],
        ['study_program_code' => 'IBM', 'version' => '2024'],
        ['study_program_code' => 'IDAF', 'version' => '2024'],
        ['study_program_code' => 'ECI', 'version' => '2024'],
        ['study_program_code' => 'EB', 'version' => '2024'],
        ['study_program_code' => 'CHI', 'version' => '2024'],
        ['study_program_code' => 'ID', 'version' => '2024'],
        ['study_program_code' => 'IPDM', 'version' => '2024'],
        ['study_program_code' => 'FDT', 'version' => '2024'],
        ['study_program_code' => 'VCD', 'version' => '2024'],
        ['study_program_code' => 'SC', 'version' => '2024'],
        ['study_program_code' => 'CMC', 'version' => '2024'],
        ['study_program_code' => 'IMI', 'version' => '2024'],
        ['study_program_code' => 'ETE', 'version' => '2024'],
        ['study_program_code' => 'ECTE', 'version' => '2024'],
    ];

    /**
     * Seed one active curriculum for every study program with course data.
     */
    public function run(): void
    {
        $studyPrograms = StudyProgram::query()->get()->keyBy('code');

        foreach (self::CURRICULA as $curriculum) {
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
