<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use App\Services\AcademicPlanService;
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
        $this->withoutVite();
    }

    public function test_a_new_profile_has_no_program_and_requires_selection_to_open_recommendations(): void
    {
        $program = StudyProgram::factory()->create([
            'code' => 'BIS',
            'name' => 'Business Information System',
        ]);

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Choose your study program');

        $profile = StudentProfile::query()->firstOrFail();

        $this->assertNull($profile->study_program_id);
        $this->assertSame(1, $profile->current_semester);
        $this->assertNull($profile->name);

        $this->get('/recommendations')
            ->assertOk()
            ->assertSee('data-recommendations-setup-dialog')
            ->assertSee(route('profile').'#study-program')
            ->assertDontSee('data-recommendation-list');

        $this->putJson(route('profile.update'), [
            'study_program_id' => $program->id,
            'current_semester' => 1,
        ])->assertOk();
        $this->get('/recommendations')->assertOk()->assertDontSee('data-recommendations-setup-dialog');

        $this->putJson(route('profile.update'), [
            'study_program_id' => null,
            'current_semester' => 1,
        ])->assertOk();
        $this->get('/recommendations')->assertOk()->assertSee('data-recommendations-setup-dialog');
    }

    public function test_a_recommended_course_can_be_marked_taken_and_undone(): void
    {
        [, , $course] = $this->academicContext();
        $otherCourse = Course::factory()->create();

        $this->post(route('recommendations.complete-course', $otherCourse))->assertNotFound();
        $this->post(route('recommendations.complete-course', $course))
            ->assertRedirect(route('recommendations').'#recommendation-list-title');

        $entry = app(StudentProfileService::class)->current()->courses()->sole();
        $this->assertSame('N/G', $entry->grade);
        $this->get('/recommendations')->assertOk()
            ->assertSee('Undo')
            ->assertDontSee('Already taken');

        $this->delete(route('recommendations.undo-completed-course', $entry->id))
            ->assertRedirect(route('recommendations').'#recommendation-list-title');
        $this->assertDatabaseMissing('student_courses', ['id' => $entry->id]);
        $this->get('/recommendations')->assertSee('Already taken');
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

    public function test_profile_catalog_includes_courses_from_other_study_programs(): void
    {
        [$program] = $this->academicContext();

        $otherProgram = StudyProgram::factory()->create([
            'code' => 'INF',
            'name' => 'Informatics',
        ]);
        $otherCurriculum = Curriculum::factory()->for($otherProgram)->create([
            'name' => 'Kurikulum Informatics',
            'version' => '2024',
            'effective_year' => 2024,
        ]);
        $otherCourse = Course::factory()->create([
            'code' => 'INF201',
            'name' => 'Data Structures',
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $otherCurriculum->id,
            'course_id' => $otherCourse->id,
            'recommended_semester' => 4,
            'course_category' => 'mandatory',
        ]);

        $catalog = collect($this->getJson(route('course-catalog', ['study_program' => $program->id]))
            ->assertOk()
            ->json('courses'))
            ->keyBy('id');

        $this->assertTrue($catalog->has($otherCourse->id));
        $this->assertSame(4, $catalog[$otherCourse->id]['semester']);
        $this->assertFalse($catalog[$otherCourse->id]['is_own_program']);

        $this->putJson(route('profile.update'), [
            'study_program_id' => $program->id,
            'current_semester' => 3,
            'completed_courses' => [
                [
                    'course_id' => $otherCourse->id,
                    'semester' => 2,
                    'grade' => 'A',
                ],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('student_courses', [
            'course_id' => $otherCourse->id,
            'semester_taken' => 2,
            'grade' => 'A',
        ]);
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

    public function test_recommendations_prioritise_uncompleted_courses_from_earlier_semesters(): void
    {
        [, $curriculum, $completedCourse] = $this->academicContext();
        $profile = app(StudentProfileService::class)->current();
        $profile->update(['current_semester' => 3]);
        $profile->courses()->create([
            'course_id' => $completedCourse->id,
            'semester_taken' => 1,
            'grade' => 'A',
        ]);
        $profile->load('courses.course');

        $addCourse = function (int $semester, string $code, string $name) use ($curriculum): Course {
            $course = Course::factory()->create(['code' => $code, 'name' => $name]);
            CurriculumCourse::factory()->create([
                'curriculum_id' => $curriculum->id,
                'course_id' => $course->id,
                'recommended_semester' => $semester,
            ]);

            return $course;
        };

        $semesterOne = $addCourse(1, 'BIS110', 'Business Mathematics');
        $semesterTwo = $addCourse(2, 'BIS210', 'Data Structures');
        $semesterThree = $addCourse(3, 'BIS310', 'Enterprise Architecture');

        $recommendations = app(AcademicPlanService::class)->recommendations($profile);

        $this->assertSame(
            [$semesterOne->code, $semesterTwo->code, $semesterThree->code],
            array_column($recommendations, 'code'),
        );
        $this->assertSame(['High', 'High', 'High'], array_column($recommendations, 'priority'));

        $this->get(route('recommendations'))
            ->assertOk()
            ->assertSeeInOrder([$semesterOne->name, $semesterTwo->name, $semesterThree->name]);
    }

    public function test_survey_support_only_changes_ranking_within_the_students_curriculum(): void
    {
        [$program, $curriculum, $course] = $this->academicContext();
        $alternative = Course::factory()->create([
            'code' => 'BIS202',
            'name' => 'Introduction to Business Systems',
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $alternative->id,
            'recommended_semester' => 1,
            'course_category' => 'mandatory',
        ]);
        $profile = app(StudentProfileService::class)->current();
        $plan = app(AcademicPlanService::class);
        config(['pathway.survey_course_support' => ['INF' => [$alternative->code => 3]]]);
        $baseline = $plan->recommendations($profile);

        $this->assertSame([$course->code, $alternative->code], array_column($baseline, 'code'));

        config(['pathway.survey_course_support' => [$program->code => [$alternative->code => 3, 'OUTSIDE' => 5]]]);
        $ranked = $plan->recommendations($profile);

        $this->assertSame([$alternative->code, $course->code], array_column($ranked, 'code'));
        $this->assertSame($baseline[0], $ranked[1]);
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
            'course_category' => 'mandatory',
        ]);

        app(StudentProfileService::class)->current()->update(['study_program_id' => $program->id]);

        return [$program, $curriculum, $course];
    }
}
