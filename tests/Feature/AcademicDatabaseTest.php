<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\StudyProgram;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AcademicDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_academic_seeders_are_idempotent(): void
    {
        $this->seed();

        $counts = $this->academicRecordCounts();

        $this->seed();

        $this->assertSame($counts, $this->academicRecordCounts());
    }

    public function test_only_academic_master_tables_are_persisted(): void
    {
        foreach ([
            'users',
            'password_reset_tokens',
            'sessions',
            'cache',
            'cache_locks',
            'jobs',
            'job_batches',
            'failed_jobs',
            'student_profiles',
            'student_courses',
            'student_elective_selections',
            'study_plan_items',
            'student_experiences',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table [{$table}] should not exist.");
        }

        $this->assertTrue(Schema::hasTable('faculties'));
        $this->assertTrue(Schema::hasTable('study_programs'));
        $this->assertTrue(Schema::hasTable('courses'));
        $this->assertTrue(Schema::hasTable('curricula'));
        $this->assertTrue(Schema::hasTable('curriculum_courses'));
    }

    public function test_seeders_keep_one_active_curriculum_per_program(): void
    {
        $this->seed();

        $informatics = StudyProgram::where('code', 'INF')->firstOrFail();

        $this->assertSame(
            ['2024'],
            $informatics->curricula()->orderBy('version')->pluck('version')->all(),
        );
        $this->assertSame('2024', $informatics->activeCurriculum->version);
        $this->assertSame(
            1,
            Curriculum::where('study_program_id', $informatics->id)->where('is_active', true)->count(),
        );
        $this->assertSame(
            0,
            Curriculum::where('study_program_id', $informatics->id)->where('is_active', false)->count(),
        );
    }

    public function test_seeded_curriculum_exposes_semester_and_category_details(): void
    {
        $this->seed();

        $informatics = StudyProgram::where('code', 'INF')->firstOrFail();
        $curriculum = $informatics->activeCurriculum;

        $semesterOneNames = $curriculum->curriculumCourses()
            ->where('recommended_semester', 1)
            ->with('course')
            ->get()
            ->pluck('course.name')
            ->all();

        $this->assertEqualsCanonicalizing([
            'Dasar Sistem Komputer',
            'Algoritma dan Pemrograman',
            'Kalkulus I',
            'Data Analytics Essentials',
            'Bahasa Inggris',
            'Bahasa Indonesia',
            'Agama dan Hidup Bermakna',
        ], $semesterOneNames);
        $this->assertTrue($curriculum->curriculumCourses()->where('course_category', 'mandatory')->exists());
        $this->assertTrue($curriculum->curriculumCourses()->where('course_category', 'elective')->exists());
    }

    public function test_seeders_mark_only_programs_with_survey_respondents_as_supported(): void
    {
        $this->seed();

        $this->assertSame(
            ['BIS', 'DSA', 'INF'],
            StudyProgram::surveySupported()->orderBy('code')->pluck('code')->all(),
        );
    }

    public function test_seeded_academic_structure_matches_the_workbook(): void
    {
        $this->seed();

        $this->assertSame(5, Faculty::count());
        $this->assertSame(42, StudyProgram::count());
        $this->assertSame(41, Curriculum::count());
        $this->assertSame(787, Course::count());
        $this->assertSame(1775, CurriculumCourse::count());

        $this->assertTrue(StudyProgram::where('code', 'ITEP')->doesntHave('curricula')->exists());
        $this->assertSame(
            41,
            StudyProgram::where('code', '!=', 'ITEP')->whereHas('activeCurriculum')->count(),
        );
    }

    public function test_academic_relationships_return_curriculum_course_details(): void
    {
        $faculty = Faculty::factory()->create();
        $program = StudyProgram::factory()->for($faculty)->create();
        $curriculum = Curriculum::factory()->for($program)->create();
        $course = Course::factory()->create();

        CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $course->id,
            'recommended_semester' => 3,
            'course_category' => 'elective',
        ]);

        $this->assertTrue($faculty->studyPrograms()->whereKey($program->id)->exists());
        $this->assertTrue($program->faculty->is($faculty));
        $this->assertTrue($program->curricula->contains($curriculum));
        $this->assertTrue($curriculum->courses->contains($course));
        $this->assertSame(3, $curriculum->courses->first()->pivot->recommended_semester);
        $this->assertSame('elective', $curriculum->courses->first()->pivot->course_category);

        $assignment = $curriculum->curriculumCourses()->sole();

        $this->assertTrue($assignment->curriculum->is($curriculum));
        $this->assertTrue($assignment->course->is($course));
        $this->assertSame(3, $assignment->recommended_semester);
        $this->assertSame('elective', $assignment->course_category);
    }

    public function test_a_course_can_be_reused_across_curriculum_versions_with_different_semesters(): void
    {
        $program = StudyProgram::factory()->create();
        $oldCurriculum = Curriculum::factory()->for($program)->inactive()->create(['version' => '2020']);
        $newCurriculum = Curriculum::factory()->for($program)->create(['version' => '2024']);
        $course = Course::factory()->create();

        CurriculumCourse::factory()->create([
            'curriculum_id' => $oldCurriculum->id,
            'course_id' => $course->id,
            'recommended_semester' => 3,
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $newCurriculum->id,
            'course_id' => $course->id,
            'recommended_semester' => 2,
        ]);

        $semestersByVersion = $course->curricula->mapWithKeys(
            fn (Curriculum $curriculum): array => [$curriculum->version => $curriculum->pivot->recommended_semester],
        );

        $this->assertSame(3, $semestersByVersion['2020']);
        $this->assertSame(2, $semestersByVersion['2024']);
        $this->assertTrue($program->curricula->contains($oldCurriculum));
    }

    public function test_only_one_curriculum_per_program_can_be_active(): void
    {
        $program = StudyProgram::factory()->create();
        $first = Curriculum::factory()->for($program)->create();
        $second = Curriculum::factory()->for($program)->create();

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
        $this->assertSame($second->id, $program->activeCurriculum->id);
    }

    public function test_survey_support_is_independent_of_active_status(): void
    {
        $inactiveSupported = StudyProgram::factory()->inactive()->surveySupported()->create();
        $activeUnsupported = StudyProgram::factory()->create();

        $supportedIds = StudyProgram::surveySupported()->pluck('id');

        $this->assertTrue($supportedIds->contains($inactiveSupported->id));
        $this->assertFalse($supportedIds->contains($activeUnsupported->id));
    }

    public function test_faculty_codes_must_be_unique(): void
    {
        Faculty::factory()->create(['code' => 'FTI']);

        $this->expectException(UniqueConstraintViolationException::class);

        Faculty::factory()->create(['code' => 'FTI']);
    }

    public function test_study_program_codes_must_be_unique(): void
    {
        StudyProgram::factory()->create(['code' => 'INF']);

        $this->expectException(UniqueConstraintViolationException::class);

        StudyProgram::factory()->create(['code' => 'INF']);
    }

    public function test_course_codes_must_be_unique(): void
    {
        Course::factory()->create(['code' => 'IF101']);

        $this->expectException(UniqueConstraintViolationException::class);

        Course::factory()->create(['code' => 'IF101']);
    }

    public function test_curriculum_versions_must_be_unique_within_a_program(): void
    {
        $program = StudyProgram::factory()->create();
        Curriculum::factory()->for($program)->create(['version' => '2024']);

        $this->expectException(UniqueConstraintViolationException::class);

        Curriculum::factory()->for($program)->create(['version' => '2024']);
    }

    public function test_a_course_cannot_be_assigned_twice_to_the_same_semester_in_a_curriculum(): void
    {
        $assignment = CurriculumCourse::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        CurriculumCourse::factory()->create([
            'curriculum_id' => $assignment->curriculum_id,
            'course_id' => $assignment->course_id,
            'recommended_semester' => $assignment->recommended_semester,
        ]);
    }

    public function test_a_course_may_be_assigned_to_different_semesters_in_one_curriculum(): void
    {
        $curriculum = Curriculum::factory()->create();
        $course = Course::factory()->create();

        CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $course->id,
            'recommended_semester' => 1,
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $course->id,
            'recommended_semester' => 2,
        ]);

        $this->assertSame(
            2,
            CurriculumCourse::where('curriculum_id', $curriculum->id)->where('course_id', $course->id)->count(),
        );
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidSemesters(): array
    {
        return [
            'zero' => [0],
            'negative' => [-1],
            'above maximum' => [15],
        ];
    }

    #[DataProvider('invalidSemesters')]
    public function test_recommended_semester_must_be_between_one_and_fourteen(int $semester): void
    {
        $this->expectException(InvalidArgumentException::class);

        CurriculumCourse::factory()->create(['recommended_semester' => $semester]);
    }

    public function test_deleting_a_curriculum_removes_its_course_assignments(): void
    {
        $assignment = CurriculumCourse::factory()->create();

        $assignment->curriculum->delete();

        $this->assertDatabaseMissing('curriculum_courses', ['id' => $assignment->id]);
    }

    public function test_a_faculty_with_study_programs_cannot_be_deleted(): void
    {
        $program = StudyProgram::factory()->create();

        $this->expectException(QueryException::class);

        $program->faculty->delete();
    }

    public function test_a_course_used_by_a_curriculum_cannot_be_deleted(): void
    {
        $assignment = CurriculumCourse::factory()->create();

        $this->expectException(QueryException::class);

        $assignment->course->delete();
    }

    /**
     * @return array<string, int>
     */
    private function academicRecordCounts(): array
    {
        return [
            'faculties' => Faculty::count(),
            'study_programs' => StudyProgram::count(),
            'courses' => Course::count(),
            'curricula' => Curriculum::count(),
            'curriculum_courses' => CurriculumCourse::count(),
        ];
    }
}
