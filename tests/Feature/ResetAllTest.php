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

        $profile = app(StudentProfileService::class)->current();
        $profile->update([
            'name' => 'Ayu Pratama',
            'study_program_id' => $program->id,
            'current_semester' => 4,
            'target_semester' => 5,
            'cohort_year' => 2024,
            'gpa' => 3.62,
        ]);
        $profile->courses()->create([
            'curriculum_course_id' => $placement->id,
            'course_id' => $course->id,
            'semester_taken' => 4,
            'grade' => 'A',
        ]);
        $profile->electiveSelections()->create([
            'curriculum_course_id' => $placement->id,
            'course_id' => $course->id,
        ]);
        $profile->planItems()->create([
            'course_id' => $course->id,
            'status' => 'Priority',
        ]);

        $this->deleteJson(route('reset.all'))
            ->assertOk()
            ->assertJsonPath('message', 'All profile, curriculum, and study plan data has been reset.')
            ->assertJsonPath('redirect', route('profile'));

        $profile->refresh();

        $this->assertNull($profile->name);
        $this->assertNull($profile->study_program_id);
        $this->assertNull($profile->cohort_year);
        $this->assertNull($profile->gpa);
        $this->assertSame(1, $profile->current_semester);
        $this->assertSame(2, $profile->target_semester);
        $this->assertDatabaseCount('student_courses', 0);
        $this->assertDatabaseCount('student_elective_selections', 0);
        $this->assertDatabaseCount('study_plan_items', 0);

        $this->get('/profile')->assertOk()->assertSee('data-reset-all', false);
        $this->get('/study-plan')->assertOk()->assertSee('data-reset-all', false);
    }
}
