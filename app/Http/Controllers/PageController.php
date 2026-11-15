<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function overview(): View
    {
        return $this->page('overview', [
            'overview' => config('pathway.academic_overview'),
            'previewPathway' => config('pathway.overview_pathway'),
            'recommendationPreview' => array_slice($this->recommendedCourses(), 0, 3),
        ]);
    }

    public function profile(): View
    {
        return $this->page('profile', [
            'profile' => config('pathway.profile'),
        ]);
    }

    public function recommendations(): View
    {
        $recommendations = $this->recommendedCourses();

        return $this->page('recommendations', [
            'recommendations' => $recommendations,
            'summary' => config('pathway.recommendation_summary'),
            'filters' => config('pathway.recommendation_filters'),
            'initialPlan' => $this->initialPlan(),
        ]);
    }

    public function pathways(): View
    {
        $pathways = config('pathway.pathways');
        $selectedNode = collect($pathways['nodes'])->firstWhere('id', $pathways['selected_course']);

        return $this->page('pathways', [
            'pathways' => $pathways,
            'selectedNode' => $selectedNode,
            'recommendationCodes' => config('pathway.recommendation_codes'),
            'courseCatalog' => collect(config('pathway.profile.course_catalog'))->keyBy('code')->all(),
        ]);
    }

    public function insights(): View
    {
        return $this->page('insights', [
            'insights' => config('pathway.insights'),
        ]);
    }

    public function studyPlan(): View
    {
        return $this->page('study-plan', [
            'recommendations' => $this->recommendedCourses(),
            'initialPlan' => $this->initialPlan(),
            'studyPlan' => config('pathway.study_plan'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recommendedCourses(): array
    {
        $courses = config('pathway.courses');

        return collect(config('pathway.recommendation_codes'))
            ->map(fn (string $code): array => $courses[$code])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function initialPlan(): array
    {
        $courses = config('pathway.courses');

        return collect(config('pathway.study_plan.initial_courses'))
            ->map(fn (array $entry): array => [
                ...$courses[$entry['code']],
                'status' => $entry['status'],
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, array $data = []): View
    {
        return view('pages.'.$view, [
            ...$data,
            'student' => config('pathway.student'),
            'academicYear' => config('pathway.academic_year'),
            'meta' => config('pathway.meta'),
            'university' => config('pathway.university'),
            'footer' => config('pathway.footer'),
        ]);
    }
}
