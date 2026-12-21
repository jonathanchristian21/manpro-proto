<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudyProgram;
use App\Services\StudentProfileService;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetAllTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->withoutVite();
    }

    public function test_reset_all_clears_profile_courses_electives_and_study_plan(): void
    {
        $program = StudyProgram::factory()->create();
        $curriculum = Curriculum::factory()->for($program)->create();
        $course = Course::factory()->create();
        $placement = CurriculumCourse::factory()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $course->id,
        ]);

        $profiles = app(StudentProfileService::class);
        $profiles->updateProfile([
            'name' => 'Ayu Pratama',
            'study_program_id' => $program->id,
            'current_semester' => 4,
            'target_semester' => 5,
            'cohort_year' => 2024,
            'gpa' => 3.62,
        ], [
            [
                'curriculum_course_id' => $placement->id,
                'course_id' => $course->id,
                'semester' => 4,
                'grade' => 'A',
            ],
        ], [
            [
                'curriculum_course_id' => $placement->id,
                'course_id' => $course->id,
            ],
        ]);
        $profiles->updatePlan([
            [
                'course_id' => $course->id,
                'status' => 'Priority',
            ],
        ]);

        $this->deleteJson(route('reset.all'))
            ->assertOk()
            ->assertJsonPath('message', 'All profile, curriculum, and study plan data has been reset.')
            ->assertJsonPath('redirect', route('profile'));

        $profile = app(StudentProfileService::class)->current();

        $this->assertNull($profile->name);
        $this->assertNull($profile->study_program_id);
        $this->assertNull($profile->cohort_year);
        $this->assertNull($profile->gpa);
        $this->assertSame(1, $profile->current_semester);
        $this->assertSame(2, $profile->target_semester);
        $this->assertTrue($profile->courses->isEmpty());
        $this->assertTrue($profile->electiveSelections->isEmpty());
        $this->assertTrue($profile->planItems->isEmpty());

        $this->get('/profile')->assertOk()->assertSee('data-reset-all', false);
        $this->get('/study-plan')->assertOk()->assertSee('data-reset-all', false);
    }
}
