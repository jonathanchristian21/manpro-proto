<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use App\Services\StudentProfileService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPlanningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_visiting_the_profile_creates_a_database_profile_for_the_default_program(): void
    {
        $program = StudyProgram::factory()->create([
            'code' => 'BIS',
            'name' => 'Business Information System',
        ]);

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Business Information System');

        $profile = StudentProfile::query()->firstOrFail();

        $this->assertSame($program->id, $profile->study_program_id);
        $this->assertSame(1, $profile->current_semester);
        $this->assertNull($profile->name);
    }

    public function test_profile_update_persists_courses_interests_and_experience(): void
    {
        [$program, $curriculum, $course] = $this->academicContext();
        $profile = app(StudentProfileService::class)->current();

        $this->putJson(route('profile.update'), [
            'name' => 'Ayu Pratama',
            'study_program_id' => $program->id,
            'current_semester' => 3,
            'academic_year' => '2026/2027 Odd',
            'cohort_year' => 2024,
            'gpa' => 3.62,
            'interests' => ['data analytics', 'product design'],
            'completed_courses' => [
                [
                    'course_id' => $course->id,
                    'semester' => 2,
                    'grade' => 'A',
                ],
            ],
            'experiences' => [
                [
                    'type' => 'Internship',
                    'title' => 'Data Analyst Intern',
                    'organization' => 'Northwind',
                    'start_month' => 'Jun',
                    'start_year' => 2025,
                    'end_month' => 'Aug',
                    'end_year' => 2025,
                    'description' => 'Built weekly reporting dashboards.',
                ],
            ],
        ])->assertOk()->assertJson(['message' => 'Profile saved.']);

        $profile->refresh()->load(['courses', 'experiences']);

        $this->assertSame('Ayu Pratama', $profile->name);
        $this->assertSame($program->id, $profile->study_program_id);
        $this->assertSame(3, $profile->current_semester);
        $this->assertSame(2024, $profile->cohort_year);
        $this->assertSame(['data analytics', 'product design'], $profile->interests);
        $this->assertSame($course->id, $profile->courses->first()->course_id);
        $this->assertSame(2, $profile->courses->first()->semester_taken);
        $this->assertSame('A', $profile->courses->first()->grade);
        $this->assertSame('Data Analyst Intern', $profile->experiences->first()->title);
    }

    public function test_study_plan_update_persists_curriculum_courses(): void
    {
        [$program, $curriculum, $course] = $this->academicContext();
        $profile = app(StudentProfileService::class)->current();

        $this->putJson(route('study-plan.update'), [
            'items' => [
                ['code' => $course->code, 'status' => 'Priority'],
            ],
        ])->assertOk()->assertJson(['message' => 'Study plan saved.']);

        $this->assertDatabaseHas('study_plan_items', [
            'student_profile_id' => $profile->id,
            'course_id' => $course->id,
            'status' => 'Priority',
        ]);
    }

    public function test_study_plan_rejects_courses_outside_the_active_curriculum(): void
    {
        [$program, $curriculum] = $this->academicContext();
        $otherProgram = StudyProgram::factory()->create();
        $otherCurriculum = Curriculum::factory()->for($otherProgram)->create();
        $otherCourse = Course::factory()->create();
        CurriculumCourse::factory()->create([
            'curriculum_id' => $otherCurriculum->id,
            'course_id' => $otherCourse->id,
        ]);

        $this->putJson(route('study-plan.update'), [
            'items' => [
                ['code' => $otherCourse->code, 'status' => 'Planned'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_recommendations_skip_completed_courses(): void
    {
        [$program, $curriculum, $completedCourse] = $this->academicContext();
        $remainingCourse = Course::factory()->create([
            'code' => 'BIS202',
            'name' => 'Enterprise Systems',
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $remainingCourse->id,
            'recommended_semester' => 1,
        ]);

        $profile = app(StudentProfileService::class)->current();
        $profile->courses()->create([
            'course_id' => $completedCourse->id,
            'semester_taken' => 1,
            'grade' => 'A',
        ]);

        $this->get('/recommendations')
            ->assertOk()
            ->assertSee('Enterprise Systems')
            ->assertDontSee($completedCourse->name);
    }

    /**
     * @return array{0: StudyProgram, 1: Curriculum, 2: Course}
     */
    private function academicContext(): array
    {
        $program = StudyProgram::factory()->create([
            'code' => 'BIS',
            'name' => 'Business Information System',
        ]);
        $curriculum = Curriculum::factory()->for($program)->create([
            'name' => 'Kurikulum Business Information System',
            'version' => '2024',
            'effective_year' => 2024,
        ]);
        $course = Course::factory()->create([
            'code' => 'BIS101',
            'name' => 'Foundations of Business',
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $course->id,
            'recommended_semester' => 1,
        ]);

        return [$program, $curriculum, $course];
    }
}
