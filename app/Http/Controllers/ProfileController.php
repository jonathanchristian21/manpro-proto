<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\StudyProgram;
use App\Services\AcademicPlanService;
use App\Services\StudentProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct(
        private readonly StudentProfileService $profiles,
        private readonly AcademicPlanService $plan,
    ) {}

    public function update(Request $request): JsonResponse
    {
        $grades = array_keys(config('pathway.profile.grades', []));
        $months = config('pathway.profile.experience_months', []);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'study_program_id' => ['present', 'nullable', 'integer', Rule::exists('study_programs', 'id')->where('is_active', true)],
            'current_semester' => ['required', 'integer', 'between:1,8'],
            'academic_year' => ['nullable', 'string', 'max:20'],
            'cohort_year' => ['nullable', 'integer', 'between:2000,2100'],
            'gpa' => ['nullable', 'numeric', 'between:0,4'],
            'interests' => ['nullable', 'array', 'max:12'],
            'interests.*' => ['string', 'max:100'],
            'goals' => ['nullable', 'string', 'max:2000'],
            'completed_courses' => ['nullable', 'array', 'max:200'],
            'completed_courses.*.course_id' => ['required', 'integer', 'exists:courses,id'],
            'completed_courses.*.semester' => ['required', 'integer', 'between:1,14'],
            'completed_courses.*.grade' => ['required', 'string', Rule::in($grades)],
            'experiences' => ['nullable', 'array', 'max:20'],
            'experiences.*.type' => ['required', 'string', 'max:50'],
            'experiences.*.title' => ['required', 'string', 'max:255'],
            'experiences.*.organization' => ['required', 'string', 'max:255'],
            'experiences.*.start_month' => ['required', 'string', Rule::in($months)],
            'experiences.*.start_year' => ['required', 'integer', 'between:2000,2100'],
            'experiences.*.end_month' => ['required', 'string', Rule::in($months)],
            'experiences.*.end_year' => ['required', 'integer', 'between:2000,2100'],
            'experiences.*.description' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile = $this->profiles->current();
        $courses = collect($validated['completed_courses'] ?? [])
            ->unique('course_id')
            ->values();
        $experiences = collect($validated['experiences'] ?? [])->values();
        $interests = collect($validated['interests'] ?? [])
            ->map(fn (string $interest): string => trim($interest))
            ->filter()
            ->unique()
            ->values()
            ->all();

        DB::transaction(function () use ($profile, $validated, $courses, $experiences, $interests): void {
            $profile->update([
                'name' => filled($validated['name'] ?? null) ? trim($validated['name']) : null,
                'study_program_id' => $validated['study_program_id'],
                'current_semester' => $validated['current_semester'],
                'academic_year' => $validated['academic_year'] ?? null,
                'cohort_year' => $validated['cohort_year'] ?? null,
                'gpa' => $validated['gpa'] ?? null,
                'interests' => $interests,
                'goals' => filled($validated['goals'] ?? null) ? trim($validated['goals']) : null,
            ]);

            $profile->courses()->delete();

            foreach ($courses as $course) {
                $profile->courses()->create([
                    'course_id' => $course['course_id'],
                    'semester_taken' => $course['semester'],
                    'grade' => $course['grade'],
                ]);
            }

            $profile->experiences()->delete();

            foreach ($experiences as $experience) {
                $profile->experiences()->create($experience);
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

    public function completeCourse(Course $course): RedirectResponse
    {
        $profile = $this->profiles->current();

        if (! $profile->study_program_id) {
            return redirect()->route('recommendations');
        }

        abort_unless($this->plan->assignments($profile)->contains('course_id', $course->id), 404);

        $entry = $profile->courses()->firstOrCreate(
            ['course_id' => $course->id],
            ['semester_taken' => $profile->current_semester, 'grade' => 'N/G'],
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
}
