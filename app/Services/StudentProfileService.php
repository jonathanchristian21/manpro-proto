<?php

namespace App\Services;

use App\Data\StudentCourseRecord;
use App\Data\StudentElectiveSelection;
use App\Data\StudentProfile;
use App\Data\StudyPlanItem;
use App\Models\Course;
use App\Models\StudyProgram;
use Illuminate\Contracts\Session\Session;

class StudentProfileService
{
    private const SESSION_KEY = 'pathway.student';

    public function __construct(
        private readonly Session $session,
    ) {}

    /**
     * Resolve the visitor's state for the current browser session.
     */
    public function current(): StudentProfile
    {
        $state = $this->readState();

        $program = filled($state['study_program_id'])
            ? StudyProgram::query()
                ->with(['faculty', 'activeCurriculum'])
                ->find($state['study_program_id'])
            : null;

        $courseIds = collect($state['completed_courses'])
            ->pluck('course_id')
            ->merge(collect($state['elective_selections'])->pluck('course_id'))
            ->merge(collect($state['plan_items'])->pluck('course_id'))
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();

        $courses = $courseIds->isEmpty()
            ? collect()
            : Course::query()->whereIn('id', $courseIds)->get()->keyBy('id');

        $completedCourses = collect($state['completed_courses'])
            ->map(function (array $row) use ($courses): ?StudentCourseRecord {
                $course = $courses->get((int) $row['course_id']);

                if (! $course) {
                    return null;
                }

                return new StudentCourseRecord(
                    curriculum_course_id: filled($row['curriculum_course_id'] ?? null) ? (int) $row['curriculum_course_id'] : null,
                    course_id: (int) $row['course_id'],
                    semester_taken: (int) $row['semester_taken'],
                    grade: (string) $row['grade'],
                    course: $course,
                );
            })
            ->filter()
            ->values();

        $electiveSelections = collect($state['elective_selections'])
            ->map(function (array $row) use ($courses): ?StudentElectiveSelection {
                $course = $courses->get((int) $row['course_id']);

                if (! $course) {
                    return null;
                }

                return new StudentElectiveSelection(
                    curriculum_course_id: (int) $row['curriculum_course_id'],
                    course_id: (int) $row['course_id'],
                    course: $course,
                );
            })
            ->filter()
            ->values();

        $planItems = collect($state['plan_items'])
            ->map(function (array $row) use ($courses): ?StudyPlanItem {
                $course = $courses->get((int) $row['course_id']);

                if (! $course) {
                    return null;
                }

                return new StudyPlanItem(
                    course_id: (int) $row['course_id'],
                    status: (string) $row['status'],
                    course: $course,
                );
            })
            ->filter()
            ->values();

        return new StudentProfile(
            name: $state['name'],
            study_program_id: $program?->id,
            current_semester: $state['current_semester'],
            target_semester: $state['target_semester'],
            cohort_year: $state['cohort_year'],
            academic_year: $state['academic_year'],
            gpa: $state['gpa'],
            courses: $completedCourses,
            electiveSelections: $electiveSelections,
            planItems: $planItems,
            studyProgram: $program,
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array{curriculum_course_id?: int|string|null, course_id: int|string, semester: int|string, grade: string}>  $completedCourses
     * @param  array<int, array{curriculum_course_id: int|string, course_id: int|string}>  $electiveSelections
     */
    public function updateProfile(array $attributes, array $completedCourses, array $electiveSelections): StudentProfile
    {
        $state = $this->readState();

        $state['name'] = filled($attributes['name'] ?? null) ? trim((string) $attributes['name']) : null;
        $state['study_program_id'] = filled($attributes['study_program_id'] ?? null)
            ? (int) $attributes['study_program_id']
            : null;
        $state['current_semester'] = (int) ($attributes['current_semester'] ?? $state['current_semester']);
        $state['target_semester'] = (int) $attributes['target_semester'];
        $state['cohort_year'] = filled($attributes['cohort_year'] ?? null)
            ? (int) $attributes['cohort_year']
            : null;
        $state['academic_year'] = $attributes['academic_year'] ?? $state['academic_year'] ?? $this->defaultAcademicYear();
        $state['gpa'] = filled($attributes['gpa'] ?? null)
            ? number_format((float) $attributes['gpa'], 2, '.', '')
            : null;
        $state['completed_courses'] = array_values(array_map(
            fn (array $course): array => [
                'curriculum_course_id' => filled($course['curriculum_course_id'] ?? null)
                    ? (int) $course['curriculum_course_id']
                    : null,
                'course_id' => (int) $course['course_id'],
                'semester_taken' => (int) $course['semester'],
                'grade' => (string) $course['grade'],
            ],
            $completedCourses,
        ));
        $state['elective_selections'] = array_values(array_map(
            fn (array $selection): array => [
                'curriculum_course_id' => (int) $selection['curriculum_course_id'],
                'course_id' => (int) $selection['course_id'],
            ],
            $electiveSelections,
        ));

        $this->session->put(self::SESSION_KEY, $state);

        return $this->current();
    }

    public function addCompletedCourse(
        int $courseId,
        ?int $curriculumCourseId,
        int $semesterTaken,
        string $grade,
    ): bool {
        $state = $this->readState();

        foreach ($state['completed_courses'] as $course) {
            if ((int) $course['course_id'] === $courseId) {
                return false;
            }
        }

        $state['completed_courses'][] = [
            'curriculum_course_id' => $curriculumCourseId,
            'course_id' => $courseId,
            'semester_taken' => $semesterTaken,
            'grade' => $grade,
        ];

        $this->session->put(self::SESSION_KEY, $state);

        return true;
    }

    public function undoCompletedCourse(int $courseId): bool
    {
        $state = $this->readState();
        $remaining = array_values(array_filter(
            $state['completed_courses'],
            fn (array $course): bool => ! (
                (int) $course['course_id'] === $courseId
                && ($course['grade'] ?? null) === 'N/G'
            ),
        ));

        if (count($remaining) === count($state['completed_courses'])) {
            return false;
        }

        $state['completed_courses'] = $remaining;
        $this->session->put(self::SESSION_KEY, $state);

        return true;
    }

    /**
     * @param  array<int, array{course_id: int|string, status: string}>  $items
     */
    public function updatePlan(array $items): void
    {
        $state = $this->readState();
        $state['plan_items'] = array_values(array_map(
            fn (array $item): array => [
                'course_id' => (int) $item['course_id'],
                'status' => (string) $item['status'],
            ],
            $items,
        ));

        $this->session->put(self::SESSION_KEY, $state);
    }

    public function reset(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function defaultAcademicYear(): string
    {
        $year = (int) now()->format('Y');
        $startYear = (int) now()->format('n') >= 8 ? $year : $year - 1;

        return $startYear.'/'.($startYear + 1).' Odd';
    }

    /**
     * @return array{
     *     name: string|null,
     *     study_program_id: int|null,
     *     current_semester: int,
     *     target_semester: int|null,
     *     cohort_year: int|null,
     *     academic_year: string,
     *     gpa: string|null,
     *     completed_courses: array<int, array{curriculum_course_id: int|null, course_id: int, semester_taken: int, grade: string}>,
     *     elective_selections: array<int, array{curriculum_course_id: int, course_id: int}>,
     *     plan_items: array<int, array{course_id: int, status: string}>
     * }
     */
    private function readState(): array
    {
        $defaults = [
            'name' => null,
            'study_program_id' => null,
            'current_semester' => 1,
            'target_semester' => 2,
            'cohort_year' => null,
            'academic_year' => $this->defaultAcademicYear(),
            'gpa' => null,
            'completed_courses' => [],
            'elective_selections' => [],
            'plan_items' => [],
        ];

        $state = $this->session->get(self::SESSION_KEY);

        if (! is_array($state)) {
            return $defaults;
        }

        $state = array_replace($defaults, $state);

        $state['name'] = filled($state['name'] ?? null) ? (string) $state['name'] : null;
        $state['study_program_id'] = filled($state['study_program_id'] ?? null)
            ? (int) $state['study_program_id']
            : null;
        $state['current_semester'] = (int) $state['current_semester'];
        $state['target_semester'] = filled($state['target_semester'] ?? null)
            ? (int) $state['target_semester']
            : null;
        $state['cohort_year'] = filled($state['cohort_year'] ?? null) ? (int) $state['cohort_year'] : null;
        $state['academic_year'] = (string) ($state['academic_year'] ?? $defaults['academic_year']);
        $state['gpa'] = filled($state['gpa'] ?? null) ? (string) $state['gpa'] : null;
        $state['completed_courses'] = is_array($state['completed_courses']) ? array_values($state['completed_courses']) : [];
        $state['elective_selections'] = is_array($state['elective_selections']) ? array_values($state['elective_selections']) : [];
        $state['plan_items'] = is_array($state['plan_items']) ? array_values($state['plan_items']) : [];

        return $state;
    }
}
