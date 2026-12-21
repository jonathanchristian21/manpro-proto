<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudyProgram;
use App\Services\StudentProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageRoutesTest extends TestCase
{
    use RefreshDatabase;

    private StudyProgram $program;

    private Curriculum $curriculum;

    private Course $mandatoryCourse;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->program = StudyProgram::factory()->create([
            'code' => 'BIS',
            'name' => 'Business Information System',
        ]);
        $this->curriculum = Curriculum::factory()->for($this->program)->create([
            'name' => 'Kurikulum Business Information System',
            'version' => '2024',
            'effective_year' => 2024,
        ]);
        $this->mandatoryCourse = Course::factory()->create([
            'code' => 'BIS101',
            'name' => 'Foundations of Business',
        ]);
        CurriculumCourse::factory()->create([
            'curriculum_id' => $this->curriculum->id,
            'course_id' => $this->mandatoryCourse->id,
            'recommended_semester' => 1,
            'course_category' => 'mandatory',
        ]);

        $placeholder = Course::factory()->create([
            'code' => 'MK-KONSENTRASI',
            'name' => 'MK Konsentrasi',
            'is_placeholder' => true,
        ]);
        CurriculumCourse::factory()->elective()->create([
            'curriculum_id' => $this->curriculum->id,
            'course_id' => $placeholder->id,
            'recommended_semester' => 6,
            'slot' => 1,
        ]);

        app(StudentProfileService::class)->updateProfile([
            'name' => 'Ayu Pratama',
            'study_program_id' => $this->program->id,
            'current_semester' => 4,
            'target_semester' => 5,
            'cohort_year' => 2024,
            'academic_year' => '2026/2027 Odd',
            'gpa' => 3.9,
        ], [], []);
    }

    public function test_root_redirects_to_the_overview_page(): void
    {
        $this->get('/')->assertRedirect(route('overview'));
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function pages(): array
    {
        return [
            'overview' => ['overview', 'See the shape of your degree before you choose.', 'overview-hero'],
            'profile' => ['profile', 'One place for your profile and your curriculum.', 'data-profile-form'],
            'recommendations' => ['recommendations', 'A shortlist with a reason behind every course.', 'data-recommendation-list'],
            'study plan' => ['study-plan', 'A semester you can defend.', 'data-plan-body'],
        ];
    }

    #[DataProvider('pages')]
    public function test_each_page_renders_its_primary_content(string $route, string $heading, string $hook): void
    {
        $response = $this->get(route($route));

        $response->assertOk()
            ->assertSee($heading)
            ->assertSee($hook, false)
            ->assertDontSee('Frontend prototype')
            ->assertSee('aria-current="page"', false);
    }

    public function test_pathways_redirects_to_the_profile_page(): void
    {
        $this->get(route('pathways'))
            ->assertRedirect(route('profile'));
    }

    public function test_insights_page_is_removed(): void
    {
        $this->get('/insights')->assertNotFound();

        $this->get(route('overview'))
            ->assertOk()
            ->assertDontSee('/insights', false)
            ->assertDontSee('Academic Insights');
    }

    public function test_profile_page_embeds_curriculum_workspace_data(): void
    {
        $html = $this->get(route('profile'))->getContent();

        $this->assertMatchesRegularExpression(
            '/<script type="application\/json" id="pathway-data">\s*(.*?)\s*<\/script>/s',
            $html,
            'The page data script should be present.',
        );

        preg_match('/<script type="application\/json" id="pathway-data">\s*(.*?)\s*<\/script>/s', $html, $matches);

        $data = json_decode($matches[1], true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('profile', $data);
        $this->assertArrayHasKey('curriculum', $data);
        $this->assertArrayHasKey('student', $data);
        $this->assertArrayHasKey('routes', $data);
        $this->assertSame(route('profile.update'), $data['routes']['profile']);
        $this->assertSame(route('profile.curriculum'), $data['routes']['curriculum']);
        $this->assertNotEmpty($data['curriculum']['nodes']);
        $this->assertTrue(collect($data['curriculum']['nodes'])->contains('is_elective', true));
    }

    public function test_profile_curriculum_endpoint_returns_the_selected_program(): void
    {
        $response = $this->getJson(route('profile.curriculum', ['study_program' => $this->program->id]));

        $response->assertOk()
            ->assertJsonPath('curriculum.program_id', $this->program->id)
            ->assertJsonCount(2, 'curriculum.nodes')
            ->assertJsonPath('curriculum.counts.elective', 1);

        $catalogIds = collect($response->json('catalog'))->pluck('id');
        $placeholderCourseId = $this->curriculum->curriculumCourses()
            ->where('course_category', 'elective')
            ->firstOrFail()
            ->course_id;

        $this->assertTrue($catalogIds->contains($this->mandatoryCourse->id));
        $this->assertFalse($catalogIds->contains($placeholderCourseId));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function interactivePages(): array
    {
        return [
            'profile' => ['profile', 'profile'],
            'recommendations' => ['recommendations', 'recommendations'],
            'study plan' => ['study-plan', 'studyPlan'],
        ];
    }

    #[DataProvider('interactivePages')]
    public function test_interactive_pages_embed_their_page_data(string $route, string $key): void
    {
        $html = $this->get(route($route))->getContent();

        $this->assertMatchesRegularExpression(
            '/<script type="application\/json" id="pathway-data">\s*(.*?)\s*<\/script>/s',
            $html,
            'The page data script should be present.',
        );

        preg_match('/<script type="application\/json" id="pathway-data">\s*(.*?)\s*<\/script>/s', $html, $matches);

        $data = json_decode($matches[1], true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey($key, $data);
    }

    public function test_all_frontend_routes_have_named_urls(): void
    {
        $routes = [
            'overview' => '/overview',
            'profile' => '/profile',
            'profile.curriculum' => '/profile/curriculum',
            'recommendations' => '/recommendations',
            'pathways' => '/pathways',
            'study-plan' => '/study-plan',
        ];

        foreach ($routes as $name => $path) {
            $this->assertSame(url($path), route($name));
        }
    }
}
