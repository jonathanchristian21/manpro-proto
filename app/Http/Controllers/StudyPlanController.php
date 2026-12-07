<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CurriculumCourse;
use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudyPlanController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profiles,
    ) {}

    public function update(Request $request): JsonResponse
    {
        $statuses = config('pathway.study_plan.statuses', ['Planned', 'Priority', 'Backup']);

        $validated = $request->validate([
            'items' => ['present', 'array', 'max:20'],
            'items.*.code' => ['required', 'string', 'exists:courses,code'],
            'items.*.status' => ['required', 'string', Rule::in($statuses)],
        ]);

        $profile = $this->profiles->current();
        $items = collect($validated['items'])->unique('code')->values();
        $courseIds = Course::query()
            ->whereIn('code', $items->pluck('code'))
            ->pluck('id', 'code');

        $curriculumId = $profile->studyProgram?->activeCurriculum?->id;
        $allowedIds = $curriculumId
            ? CurriculumCourse::query()
                ->where('curriculum_id', $curriculumId)
                ->whereIn('course_id', $courseIds->values())
                ->pluck('course_id')
                ->all()
            : [];

        if (collect($courseIds->values())->diff($allowedIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Every course in the study plan must belong to your active curriculum.',
            ]);
        }

        DB::transaction(function () use ($profile, $items, $courseIds): void {
            $profile->planItems()->delete();

            foreach ($items as $item) {
                $profile->planItems()->create([
                    'course_id' => $courseIds[$item['code']],
                    'status' => $item['status'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Study plan saved.',
        ]);
    }
}
