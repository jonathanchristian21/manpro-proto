<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CurriculumCourse;
use App\Models\StudyProgram;
use App\Services\AcademicPlanService;
use App\Services\PathwayService;
use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profiles,
        private readonly AcademicPlanService $plan,
        private readonly PathwayService $pathways,
    ) {}

    public function update(Request $request): JsonResponse
    {
        $grades = array_keys(config('pathway.profile.grades', []));

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'study_program_id' => ['present', 'nullable', 'integer', Rule::exists('study_programs', 'id')->where('is_active', true)],
            'target_semester' => ['required', 'integer', 'between:1,8'],
            'cohort_year' => ['nullable', 'integer', 'between:2000,2100'],
            'gpa' => ['nullable', 'numeric', 'between:0,4'],
            'completed_courses' => ['nullable', 'array', 'max:200'],
            'completed_courses.*.course_id' => ['required', 'integer', 'exists:courses,id'],
            'completed_courses.*.curriculum_course_id' => ['nullable', 'integer', 'exists:curriculum_courses,id'],
            'completed_courses.*.semester' => ['required', 'integer', 'between:1,14'],
            'completed_courses.*.grade' => ['required', 'string', Rule::in($grades)],
            'elective_selections' => ['nullable', 'array', 'max:100'],
            'elective_selections.*.curriculum_course_id' => ['required', 'integer', 'distinct', 'exists:curriculum_courses,id'],
            'elective_selections.*.course_id' => ['required', 'integer', 'distinct', 'exists:courses,id'],
        ]);

        $profile = $this->profiles->current();
        $program = filled($validated['study_program_id'] ?? null)
            ? StudyProgram::query()->with('activeCurriculum')->find($validated['study_program_id'])
            : null;
        $curriculumId = $program?->activeCurriculum?->id;

        $courses = collect($validated['completed_courses'] ?? [])
            ->unique('course_id')
            ->values();
        $selections = collect($validated['elective_selections'] ?? [])
            ->unique('curriculum_course_id')
            ->values();

        if ($selections->isNotEmpty() && $curriculumId === null) {
            throw ValidationException::withMessages([
                'elective_selections' => 'Choose a study program before replacing elective slots.',
            ]);
        }

        $linkedSlots = $courses->pluck('curriculum_course_id')->filter();
        $this->ensurePlacementsBelongToCurriculum(
            $curriculumId === null
                ? []
                : CurriculumCourse::query()
                    ->where('curriculum_id', $curriculumId)
                    ->whereIn('id', $linkedSlots)
                    ->pluck('id')
                    ->all(),
            $linkedSlots->all(),
            'completed_courses',
        );

        if ($curriculumId !== null) {
            $this->ensurePlacementsBelongToCurriculum(
                CurriculumCourse::query()
                    ->where('curriculum_id', $curriculumId)
                    ->where('course_category', 'elective')
                    ->whereIn('id', $selections->pluck('curriculum_course_id'))
                    ->pluck('id')
                    ->all(),
                $selections->pluck('curriculum_course_id')->all(),
                'elective_selections',
            );
        }

        DB::transaction(function () use ($profile, $validated, $courses, $selections): void {
            $profile->update([
                'name' => filled($validated['name'] ?? null) ? trim($validated['name']) : null,
                'study_program_id' => $validated['study_program_id'] ?? null,
                'target_semester' => $validated['target_semester'],
                'cohort_year' => $validated['cohort_year'] ?? null,
                'gpa' => $validated['gpa'] ?? null,
            ]);

            $profile->courses()->delete();

            foreach ($courses as $course) {
                $profile->courses()->create([
                    'curriculum_course_id' => $course['curriculum_course_id'] ?? null,
                    'course_id' => $course['course_id'],
                    'semester_taken' => $course['semester'],
                    'grade' => $course['grade'],
                ]);
            }

            $profile->electiveSelections()->delete();

            foreach ($selections as $selection) {
                $profile->electiveSelections()->create([
                    'curriculum_course_id' => $selection['curriculum_course_id'],
                    'course_id' => $selection['course_id'],
                ]);
            }
        });

        return response()->json([
            'message' => 'Profile saved.',
        ]);
    }

    public function catalog(Request $request): JsonResponse
    {
        $program = $request->filled('study_program')
            ? StudyProgram::query()
                ->where('is_active', true)
                ->find($request->integer('study_program'))
            : null;

        return response()->json([
            'courses' => $this->plan->catalog($program),
        ]);
    }

    public function curriculum(Request $request): JsonResponse
    {
        $program = $request->filled('study_program')
            ? StudyProgram::query()
                ->where('is_active', true)
                ->with('activeCurriculum')
                ->find($request->integer('study_program'))
            : null;

        return response()->json([
            'curriculum' => $this->pathways->build($this->profiles->current(), $program),
            'catalog' => $this->plan->catalog($program),
        ]);
    }

    public function completeCourse(Course $course): RedirectResponse
    {
        $profile = $this->profiles->current();

        if (! $profile->study_program_id) {
            return redirect()->route('recommendations');
        }

        $assignment = $this->plan->assignments($profile)->firstWhere('course_id', $course->id);

        abort_if($assignment === null, 404);

        $entry = $profile->courses()->firstOrCreate(
            ['course_id' => $course->id],
            [
                'curriculum_course_id' => $assignment->id,
                'semester_taken' => $profile->current_semester,
                'grade' => 'N/G',
            ],
        );

        return redirect()->to(route('recommendations').'#recommendation-list-title')
            ->with('completed_course', [
                'name' => $course->name,
                'undo_id' => $entry->wasRecentlyCreated ? $entry->id : null,
            ]);
    }

    public function undoCompletedCourse(int $entry): RedirectResponse
    {
        $profile = $this->profiles->current();
        $removed = $profile->courses()->whereKey($entry)->where('grade', 'N/G')->delete();

        return redirect()->to(route('recommendations').'#recommendation-list-title')
            ->with('recommendation_status', $removed ? 'Course marking undone.' : 'The course record has already changed.');
    }

    /**
     * @param  array<int, int|string>  $found
     * @param  array<int, int|string>  $expected
     */
    private function ensurePlacementsBelongToCurriculum(array $found, array $expected, string $field): void
    {
        if (count(array_diff(array_map('intval', $expected), array_map('intval', $found))) === 0) {
            return;
        }

        throw ValidationException::withMessages([
            $field => 'One or more curriculum slots do not belong to this study program.',
        ]);
    }
}
