<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Database\Seeder;
use RuntimeException;

class StudyProgramSeeder extends Seeder
{
    /**
     * @var array<int, array{faculty_code: string, code: string, name: string, degree_level: string, is_survey_supported: bool}>
     */
    private const STUDY_PROGRAMS = [
        ['faculty_code' => 'FTSP', 'code' => 'CE', 'name' => 'Civil Engineering', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTSP', 'code' => 'AR', 'name' => 'Architecture', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTSP', 'code' => 'ASHRE', 'name' => 'Architecture of Sustainable Housing and Real Estate', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'EE', 'name' => 'Electrical Engineering', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'IOT', 'name' => 'Internet of Things', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'SMED', 'name' => 'Sustainable Mechanical Engineering and Design', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'AUTO', 'name' => 'Automotive', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'IE', 'name' => 'Industrial Engineering', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'GLSC', 'name' => 'Global Logistics and Supply Chain', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'IBE', 'name' => 'International Business Engineering', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'INF', 'name' => 'Informatics', 'degree_level' => 'S1', 'is_survey_supported' => true],
        ['faculty_code' => 'FTI', 'code' => 'BIS', 'name' => 'Business Information System', 'degree_level' => 'S1', 'is_survey_supported' => true],
        ['faculty_code' => 'FTI', 'code' => 'DSA', 'name' => 'Data Science and Analytics', 'degree_level' => 'S1', 'is_survey_supported' => true],
        ['faculty_code' => 'FTI', 'code' => 'FT', 'name' => 'Food Technology', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FTI', 'code' => 'AI', 'name' => 'Artificial Intelligence', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'CT', 'name' => 'Creative Tourism', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'HM', 'name' => 'Hotel Management', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'FI', 'name' => 'Finance and Investment', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'BDM', 'name' => 'Branding & Digital Marketing', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'BM', 'name' => 'Business Management', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'CBM', 'name' => 'Culinary Business Management', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'BA', 'name' => 'Business Accounting', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'TA', 'name' => 'Tax Accounting', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'RBM', 'name' => 'Retail Business Management', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'DBT', 'name' => 'Digital Business Transformation', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'IBA', 'name' => 'International Business Accounting', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'ITF', 'name' => 'International Trade & Finance', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'IBM', 'name' => 'International Business Management', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'SBM', 'code' => 'IDAF', 'name' => 'International Digital Accounting & Fraud', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'ECI', 'name' => 'English for Creative Industry', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'EB', 'name' => 'English for Business', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'CHI', 'name' => 'Chinese', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'ID', 'name' => 'Interior Design', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'IPDM', 'name' => 'International Program in Digital Media', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'FDT', 'name' => 'Fashion Design and Textiles', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'VCD', 'name' => 'Visual Communication Design', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'SC', 'name' => 'Strategic Communication', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'CMC', 'name' => 'Creative Media Communication', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FHIK', 'code' => 'IMI', 'name' => 'Interactive Media & Imagineering', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FKIP', 'code' => 'ETE', 'name' => 'Elementary Teacher Education', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FKIP', 'code' => 'ECTE', 'name' => 'Early Childhood Teacher Education', 'degree_level' => 'S1', 'is_survey_supported' => false],
        ['faculty_code' => 'FKIP', 'code' => 'ITEP', 'name' => 'International Teacher Education Program', 'degree_level' => 'S1', 'is_survey_supported' => false],
    ];

    /**
     * Seed the study programs for every faculty.
     */
    public function run(): void
    {
        $facultyIds = Faculty::query()->pluck('id', 'code');

        foreach (self::STUDY_PROGRAMS as $studyProgram) {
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
