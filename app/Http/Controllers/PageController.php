<?php

namespace App\Http\Controllers;

use App\Models\StudentProfile;
use App\Services\AcademicPlanService;
use App\Services\InsightService;
use App\Services\PathwayService;
use App\Services\StudentProfileService;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profiles,
        private readonly AcademicPlanService $plan,
        private readonly PathwayService $pathways,
        private readonly InsightService $insights,
    ) {}

    public function overview(): View
    {
        $profile = $this->profiles->current();

        return $this->page('overview', [
            'overview' => $this->plan->overview($profile),
        ], $profile);
    }

    public function profile(): View
    {
        $profile = $this->profiles->current();

        return $this->page('profile', [
            'profile' => $this->plan->profilePage($profile),
        ], $profile);
    }

    public function recommendations(): View
    {
        $profile = $this->profiles->current();

        if (! $profile->study_program_id) {
            return $this->page('recommendations-setup', [
                'profileUrl' => route('profile').'#study-program',
            ], $profile);
        }

        return $this->page('recommendations', $this->plan->recommendationsPage($profile), $profile);
    }

    public function pathways(): View
    {
        $profile = $this->profiles->current();
        $pathways = $this->pathways->build($profile);

        return $this->page('pathways', [
            'pathways' => $pathways,
            'recommendationCodes' => $pathways['recommendation_codes'],
        ], $profile);
    }

    public function insights(): View
    {
        $profile = $this->profiles->current();

        return $this->page('insights', [
            'insights' => $this->insights->build(),
        ], $profile);
    }

    public function studyPlan(): View
    {
        $profile = $this->profiles->current();

        return $this->page('study-plan', $this->plan->studyPlanPage($profile), $profile);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function page(string $view, array $data, StudentProfile $profile): View
    {
        return view('pages.'.$view, [
            ...$data,
            'student' => $this->plan->student($profile),
            'academicYear' => $this->plan->academicYear($profile),
            'meta' => $this->plan->meta(),
            'university' => config('pathway.university'),
            'footer' => config('pathway.footer'),
        ]);
    }
}
