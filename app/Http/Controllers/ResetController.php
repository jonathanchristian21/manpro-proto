<?php

namespace App\Http\Controllers;

use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ResetController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profiles,
    ) {}

    public function __invoke(): JsonResponse
    {
        $profile = $this->profiles->current();

        DB::transaction(function () use ($profile): void {
            $profile->courses()->delete();
            $profile->electiveSelections()->delete();
            $profile->planItems()->delete();

            $profile->update([
                'name' => null,
                'study_program_id' => null,
                'current_semester' => 1,
                'target_semester' => 2,
                'cohort_year' => null,
                'gpa' => null,
            ]);
        });

        return response()->json([
            'message' => 'All profile, curriculum, and study plan data has been reset.',
            'redirect' => route('profile'),
        ]);
    }
}
