<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageRoutesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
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
            'profile' => ['profile', 'The context behind every recommendation.', 'data-profile-form'],
            'recommendations' => ['recommendations', 'A shortlist with a reason behind every course.', 'data-recommendation-list'],
            'pathways' => ['pathways', 'See how one course opens the next.', 'data-pathway-canvas'],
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
            ->assertSee('BIS 2024')
            ->assertDontSee('Frontend prototype')
            ->assertSee('aria-current="page"', false);
    }

    public function test_insights_page_is_hidden_from_navigation_but_still_renders(): void
    {
        $response = $this->get(route('insights'));

        $response->assertOk()
            ->assertSee('Patterns are useful when their limits are visible.')
            ->assertSee('Course combinations')
            ->assertDontSee('aria-current="page"', false);

        $this->get(route('overview'))
            ->assertOk()
            ->assertDontSee(route('insights'), false)
            ->assertDontSee('Academic Insights');
    }

    public function test_overview_uses_the_144_sks_cumulative_chart(): void
    {
        $response = $this->get(route('overview'));

        $response->assertOk()
            ->assertSee('Cumulative SKS by semester')
            ->assertSee('144 SKS graduation requirement')
            ->assertSee('2022–2026')
            ->assertDontSee('Frontend demonstration')
            ->assertDontSee('BIS 2022');
    }

    public function test_profile_uses_bis_2024_academic_details_and_concentrations(): void
    {
        $response = $this->get(route('profile'));

        $response->assertOk()
            ->assertSee('Business Information System')
            ->assertSee('Business Intelligence')
            ->assertSee('Enterprise Information System')
            ->assertSee('<option value="A"', false)
            ->assertSee('<option value="B+"', false)
            ->assertSee('<option value="N/A"', false)
            ->assertDontSee('A · 4.00')
            ->assertDontSee('N/A · —')
            ->assertDontSee('in this demo.')
            ->assertDontSee('Interests are illustrative and do not trigger a live model in this prototype.')
            ->assertDontSee('What are you working toward?');
    }

    public function test_recommendations_use_bis_concentrations_and_the_even_term(): void
    {
        $response = $this->get(route('recommendations'));

        $response->assertOk()
            ->assertSee('2026/27 · Even')
            ->assertSee('Business Intelligence')
            ->assertSee('Enterprise Information System')
            ->assertDontSee('Why this recommendation')
            ->assertDontSee('cohort avg.')
            ->assertDontSee('students');
    }

    public function test_pathways_map_is_limited_to_completed_and_semester_six_courses(): void
    {
        $response = $this->get(route('pathways'));

        $response->assertOk()
            ->assertSee('Only courses through semester 6 are shown.')
            ->assertSee('18')
            ->assertSee('courses mapped')
            ->assertSee('1st Semester')
            ->assertSee('6th Semester')
            ->assertSee('10 SKS')
            ->assertSee('viewBox="0 0 1140 380"', false)
            ->assertDontSee('Core systems')
            ->assertDontSee('Applied analysis')
            ->assertDontSee('Systems thinking')
            ->assertDontSee('Specialisation')
            ->assertDontSee('Advanced electives')
            ->assertDontSee('Average grade in illustrative cohort')
            ->assertDontSee('Students')
            ->assertDontSee('Offered');
    }

    public function test_insights_page_only_keeps_course_combinations(): void
    {
        $response = $this->get(route('insights'));

        $response->assertOk()
            ->assertSee('Course combinations')
            ->assertSee('2022–2026')
            ->assertDontSee('High-performer sequences')
            ->assertDontSee('Competency relationships')
            ->assertDontSee('GPA trends');
    }

    public function test_study_plan_uses_a_one_hour_per_sks_workload(): void
    {
        $response = $this->get(route('study-plan'));

        $response->assertOk()
            ->assertSee('1 hour per SKS')
            ->assertDontSee('including self-study')
            ->assertDontSee('1.8 hours')
            ->assertDontSee('Before the demo limit')
            ->assertDontSee('Demo plan')
            ->assertDontSee('Browser-saved plan')
            ->assertDontSee('Saved in this browser only. Nothing is sent to a server.');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function interactivePages(): array
    {
        return [
            'profile' => ['profile', 'profile'],
            'recommendations' => ['recommendations', 'recommendations'],
            'pathways' => ['pathways', 'pathways'],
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

    public function test_recommendations_page_embeds_valid_page_data(): void
    {
        $html = $this->get(route('recommendations'))->getContent();

        $this->assertMatchesRegularExpression(
            '/<script type="application\/json" id="pathway-data">\s*(.*?)\s*<\/script>/s',
            $html,
            'The page data script should be present.',
        );

        preg_match('/<script type="application\/json" id="pathway-data">\s*(.*?)\s*<\/script>/s', $html, $matches);

        $data = json_decode($matches[1], true);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('recommendations', $data);
        $this->assertArrayHasKey('initialPlan', $data);
        $this->assertNotEmpty($data['recommendations']);
        $this->assertNotEmpty($data['initialPlan']);
    }

    public function test_all_frontend_routes_have_named_urls(): void
    {
        $routes = [
            'overview' => '/overview',
            'profile' => '/profile',
            'recommendations' => '/recommendations',
            'pathways' => '/pathways',
            'insights' => '/insights',
            'study-plan' => '/study-plan',
        ];

        foreach ($routes as $name => $path) {
            $this->assertSame(url($path), route($name));
        }
    }
}
