<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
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

        $profile = app(StudentProfileService::class)->current();

        $this->assertNull($profile->study_program_id);
        $this->assertSame(1, $profile->current_semester);
        $this->assertSame(2, $profile->target_semester);
        $this->assertNull($profile->name);

        $this->get('/recommendations')
            ->assertOk()
            ->assertSee('data-recommendations-setup-dialog')
            ->assertSee(route('profile').'#study-program')
            ->assertDontSee('data-recommendation-list');

        $this->putJson(route('profile.update'), [
            'study_program_id' => $program->id,
            'target_semester' => 1,
        ])->assertOk();
        $this->get('/recommendations')->assertOk()->assertDontSee('data-recommendations-setup-dialog');

        $this->putJson(route('profile.update'), [
            'study_program_id' => null,
            'target_semester' => 1,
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

        $entry = app(StudentProfileService::class)->current()->courses->sole();
        $this->assertSame('N/G', $entry->grade);
        $this->get('/recommendations')->assertOk()
            ->assertSee('Undo')
            ->assertDontSee('Already taken');

        $this->delete(route('recommendations.undo-completed-course', $entry->course_id))
            ->assertRedirect(route('recommendations').'#recommendation-list-title');
        $this->assertTrue(app(StudentProfileService::class)->current()->courses->isEmpty());
        $this->get('/recommendations')->assertSee('Already taken');
    }

    public function test_profile_update_persists_courses_and_elective_selections(): void
    {
        [$program, $curriculum, $course] = $this->academicContext();
        $placement = CurriculumCourse::query()->where('course_id', $course->id)->sole();
        $external = Course::factory()->create([
            'code' => 'EXT101',
            'name' => 'Cross-Program Analytics',
        ]);
        $placeholder = Course::factory()->create([
            'code' => 'MK-KONSENTRASI',
            'name' => 'MK Konsentrasi',
            'is_placeholder' => true,
        ]);
        $slot = CurriculumCourse::factory()->elective()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $placeholder->id,
            'recommended_semester' => 6,
            'slot' => 1,
        ]);
        $elective = Course::factory()->create([
            'code' => 'BIS601',
            'name' => 'Customer Analytics',
        ]);

        $this->putJson(route('profile.update'), [
            'name' => 'Ayu Pratama',
            'study_program_id' => $program->id,
            'target_semester' => 3,
            'cohort_year' => 2024,
            'gpa' => 3.62,
            'completed_courses' => [
                [
                    'course_id' => $course->id,
                    'curriculum_course_id' => $placement->id,
                    'semester' => 2,
                    'grade' => 'A',
                ],
                [
                    'course_id' => $external->id,
                    'curriculum_course_id' => null,
                    'semester' => 3,
                    'grade' => 'B+',
                ],
                [
                    'course_id' => $elective->id,
                    'curriculum_course_id' => $slot->id,
                    'semester' => 6,
                    'grade' => 'N/A',
                ],
            ],
            'elective_selections' => [
                [
                    'curriculum_course_id' => $slot->id,
                    'course_id' => $elective->id,
                ],
            ],
        ])->assertOk()->assertJson(['message' => 'Profile saved.']);

        $profile = app(StudentProfileService::class)->current();

        $this->assertSame('Ayu Pratama', $profile->name);
        $this->assertSame($program->id, $profile->study_program_id);
        $this->assertSame(3, $profile->target_semester);
        $this->assertSame(2024, $profile->cohort_year);
        $this->assertSame('3.62', $profile->gpa);

        $completed = $profile->courses->keyBy('course_id');
        $this->assertCount(3, $completed);
        $this->assertSame($placement->id, $completed[$course->id]->curriculum_course_id);
        $this->assertSame(2, $completed[$course->id]->semester_taken);
        $this->assertSame('A', $completed[$course->id]->grade);
        $this->assertNull($completed[$external->id]->curriculum_course_id);
        $this->assertSame(3, $completed[$external->id]->semester_taken);
        $this->assertSame('B+', $completed[$external->id]->grade);
        $this->assertSame($slot->id, $completed[$elective->id]->curriculum_course_id);
        $this->assertSame(6, $completed[$elective->id]->semester_taken);
        $this->assertSame('N/A', $completed[$elective->id]->grade);

        $selection = $profile->electiveSelections->sole();
        $this->assertSame($slot->id, $selection->curriculum_course_id);
        $this->assertSame($elective->id, $selection->course_id);

        $curriculumResponse = $this->getJson(route('profile.curriculum', ['study_program' => $program->id]))
            ->assertOk()
            ->assertJsonPath('curriculum.counts.selected_electives', 1);
        $electiveNode = collect($curriculumResponse->json('curriculum.nodes'))->firstWhere('id', $slot->id);
        $this->assertTrue($electiveNode['completed']);
        $this->assertSame('Customer Analytics', $electiveNode['name']);
    }

    public function test_profile_can_record_placeholder_elective_slots_without_replacing_them(): void
    {
        [$program, $curriculum] = $this->academicContext();
        $placeholder = Course::factory()->create([
            'code' => 'MK-KONSENTRASI',
            'name' => 'MK Konsentrasi',
            'is_placeholder' => true,
        ]);
        $slots = collect([1, 2])->map(fn (int $slot): CurriculumCourse => CurriculumCourse::factory()->elective()->create([
            'curriculum_id' => $curriculum->id,
            'course_id' => $placeholder->id,
            'recommended_semester' => 7,
            'slot' => $slot,
        ]));

        $this->putJson(route('profile.update'), [
            'study_program_id' => $program->id,
            'target_semester' => 7,
            'completed_courses' => $slots->map(fn (CurriculumCourse $slot): array => [
                'course_id' => $placeholder->id,
                'curriculum_course_id' => $slot->id,
                'semester' => 7,
                'grade' => 'A',
            ])->all(),
            'elective_selections' => [],
        ])->assertOk()->assertJson(['message' => 'Profile saved.']);

        $profile = app(StudentProfileService::class)->current();

        $this->assertCount(2, $profile->courses);
        $this->assertEqualsCanonicalizing(
            $slots->pluck('id')->all(),
            $profile->courses->pluck('curriculum_course_id')->all(),
        );
        $this->assertTrue($profile->electiveSelections->isEmpty());

        $curriculumResponse = $this->getJson(route('profile.curriculum', ['study_program' => $program->id]))
            ->assertOk()
            ->assertJsonPath('curriculum.counts.selected_electives', 0)
            ->assertJsonPath('curriculum.counts.completed', 2);
        $nodes = collect($curriculumResponse->json('curriculum.nodes'))->keyBy('id');

        foreach ($slots as $slot) {
            $node = $nodes->get($slot->id);

            $this->assertTrue($node['completed']);
            $this->assertFalse($node['has_selection']);
            $this->assertSame('MK Konsentrasi '.$slot->slot, $node['name']);
        }
    }

    public function test_target_semester_is_the_highlighted_curriculum_semester(): void
    {
        [$program] = $this->academicContext();

        $this->putJson(route('profile.update'), [
            'study_program_id' => $program->id,
            'target_semester' => 4,
        ])->assertOk();

        $semesters = collect($this->getJson(route('profile.curriculum', ['study_program' => $program->id]))
            ->assertOk()
            ->json('curriculum.semesters'))
            ->keyBy('number');

        $this->assertSame('past', $semesters[3]['state']);
        $this->assertSame('current', $semesters[4]['state']);
        $this->assertSame('planned', $semesters[5]['state']);
    }

    public function test_profile_update_rejects_elective_slots_from_another_curriculum(): void
    {
        [$program] = $this->academicContext();
        $otherProgram = StudyProgram::factory()->create();
        $otherCurriculum = Curriculum::factory()->for($otherProgram)->create();
        $placeholder = Course::factory()->create(['is_placeholder' => true]);
        $slot = CurriculumCourse::factory()->elective()->create([
            'curriculum_id' => $otherCurriculum->id,
            'course_id' => $placeholder->id,
        ]);
        $elective = Course::factory()->create();

        $this->putJson(route('profile.update'), [
            'study_program_id' => $program->id,
            'target_semester' => 3,
            'elective_selections' => [
                [
                    'curriculum_course_id' => $slot->id,
                    'course_id' => $elective->id,
                ],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('elective_selections');
    }

    public function test_profile_update_rejects_curriculum_slots_without_a_study_program(): void
    {
        [, , $course] = $this->academicContext();
        $placement = CurriculumCourse::query()->where('course_id', $course->id)->sole();

        $this->putJson(route('profile.update'), [
            'study_program_id' => null,
            'target_semester' => 3,
            'completed_courses' => [
                [
                    'course_id' => $course->id,
                    'curriculum_course_id' => $placement->id,
                    'semester' => 1,
                    'grade' => 'A',
                ],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('completed_courses');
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
            'target_semester' => 3,
            'completed_courses' => [
                [
                    'course_id' => $otherCourse->id,
                    'semester' => 2,
                    'grade' => 'A',
                ],
            ],
        ])->assertOk();

        $completed = app(StudentProfileService::class)->current()->courses->firstWhere('course_id', $otherCourse->id);
        $this->assertNotNull($completed);
        $this->assertSame(2, $completed->semester_taken);
        $this->assertSame('A', $completed->grade);
    }

    public function test_study_plan_update_persists_curriculum_courses(): void
    {
        [$program, $curriculum, $course] = $this->academicContext();

        $this->putJson(route('study-plan.update'), [
            'items' => [
                ['code' => $course->code, 'status' => 'Priority'],
            ],
        ])->assertOk()->assertJson(['message' => 'Study plan saved.']);

        $item = app(StudentProfileService::class)->current()->planItems->sole();
        $this->assertSame($course->id, $item->course_id);
        $this->assertSame('Priority', $item->status);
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

        app(StudentProfileService::class)->addCompletedCourse($completedCourse->id, null, 1, 'A');

        $this->get('/recommendations')
            ->assertOk()
            ->assertSee('Enterprise Systems')
            ->assertDontSee($completedCourse->name);
    }

    public function test_recommendations_prioritise_uncompleted_courses_from_earlier_semesters(): void
    {
        [, $curriculum, $completedCourse] = $this->academicContext();
        $profiles = app(StudentProfileService::class);
        $profiles->updateProfile([
            'study_program_id' => $profiles->current()->study_program_id,
            'current_semester' => 3,
            'target_semester' => 4,
        ], [], []);
        $profiles->addCompletedCourse($completedCourse->id, null, 1, 'A');
        $profile = $profiles->current();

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

    public function test_recommendations_order_semesters_before_target_ahead_of_target_semester(): void
    {
        [, $curriculum, $completedCourse] = $this->academicContext();
        $profiles = app(StudentProfileService::class);
        $profiles->updateProfile([
            'study_program_id' => $profiles->current()->study_program_id,
            'current_semester' => 1,
            'target_semester' => 4,
        ], [], []);
        $profiles->addCompletedCourse($completedCourse->id, null, 1, 'A');
        $profile = $profiles->current();

        $addCourse = function (int $semester, string $code, string $name, string $category = 'mandatory') use ($curriculum): Course {
            $course = Course::factory()->create(['code' => $code, 'name' => $name]);
            CurriculumCourse::factory()->create([
                'curriculum_id' => $curriculum->id,
                'course_id' => $course->id,
                'recommended_semester' => $semester,
                'course_category' => $category,
            ]);

            return $course;
        };

        $semesterTwo = $addCourse(2, 'BIS210', 'Data Structures', 'elective');
        $semesterThree = $addCourse(3, 'BIS310', 'Enterprise Architecture', 'elective');
        $semesterFour = $addCourse(4, 'BIS410', 'Information Systems Strategy');
        $semesterFive = $addCourse(5, 'BIS510', 'Digital Transformation');

        $recommendations = app(AcademicPlanService::class)->recommendations($profile);

        $this->assertSame(
            [$semesterTwo->code, $semesterThree->code, $semesterFour->code, $semesterFive->code],
            array_column($recommendations, 'code'),
        );
        $this->assertSame(['High', 'High'], array_column(array_slice($recommendations, 0, 2), 'priority'));

        $this->get(route('recommendations'))
            ->assertOk()
            ->assertSeeInOrder([
                $semesterTwo->name,
                $semesterThree->name,
                $semesterFour->name,
                $semesterFive->name,
            ]);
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

    public function test_saved_profile_state_survives_navigation_within_the_same_session(): void
    {
        [$program, $curriculum, $course] = $this->academicContext();
        $placement = CurriculumCourse::query()->where('course_id', $course->id)->sole();

        $this->putJson(route('profile.update'), [
            'name' => 'Ayu Pratama',
            'study_program_id' => $program->id,
            'target_semester' => 3,
            'completed_courses' => [
                [
                    'course_id' => $course->id,
                    'curriculum_course_id' => $placement->id,
                    'semester' => 1,
                    'grade' => 'A',
                ],
            ],
        ])->assertOk();

        $this->get('/recommendations')
            ->assertOk()
            ->assertSee('Ayu', false)
            ->assertSee('Business Information System');

        $this->putJson(route('study-plan.update'), [
            'items' => [
                ['code' => $course->code, 'status' => 'Priority'],
            ],
        ])->assertOk();

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Ayu Pratama')
            ->assertSee('Foundations of Business');

        $this->get('/overview')
            ->assertOk()
            ->assertSee('Ayu', false);
    }

    public function test_a_new_session_starts_with_empty_profile_data(): void
    {
        [$program] = $this->academicContext();

        $this->putJson(route('profile.update'), [
            'name' => 'Ayu Pratama',
            'study_program_id' => $program->id,
            'target_semester' => 3,
        ])->assertOk();

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Ayu Pratama');

        $this->flushSession();

        $profile = app(StudentProfileService::class)->current();
        $this->assertNull($profile->name);
        $this->assertNull($profile->study_program_id);
        $this->assertSame(1, $profile->current_semester);
        $this->assertSame(2, $profile->target_semester);
        $this->assertTrue($profile->courses->isEmpty());
        $this->assertTrue($profile->electiveSelections->isEmpty());
        $this->assertTrue($profile->planItems->isEmpty());

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Choose your study program')
            ->assertDontSee('Ayu Pratama');

        $this->get('/recommendations')
            ->assertOk()
            ->assertSee('data-recommendations-setup-dialog', false);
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

        $profiles = app(StudentProfileService::class);
        $profiles->updateProfile([
            'study_program_id' => $program->id,
            'target_semester' => $profiles->current()->targetSemester(),
        ], [], []);

        return [$program, $curriculum, $course];
    }
}
