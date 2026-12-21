<?php

namespace App\Services;

use App\Data\StudentProfile;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AcademicPlanService
{
    public function __construct(
        private readonly CurriculumService $curriculum,
    ) {}

    /**
     * @return Collection<int, CurriculumCourse>
     */
    public function assignments(StudentProfile $profile): Collection
    {
        return $this->curriculum->assignments($profile);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recommendations(StudentProfile $profile): array
    {
        $assignments = $this->assignments($profile);
        $curriculum = $this->curriculum->activeCurriculum($profile);

        if ($assignments->isEmpty()) {
            return [];
        }

        $completedIds = $this->curriculum->completedCourseIds($profile);
        $targetSemester = $this->targetSemester($profile);
        $remaining = $assignments
            ->whereNotIn('course_id', $completedIds)
            ->unique('course_id')
            ->reject(fn (CurriculumCourse $assignment): bool => (bool) $assignment->course->is_placeholder)
            ->values();

        $programTokens = $this->tokens($profile->studyProgram?->name ?? '');

        $historyTokens = $this->tokens($profile->courses
            ->map(fn ($course): string => $course->course->name)
            ->implode(' '));
        $surveySupport = config('pathway.survey_course_support')[$profile->studyProgram?->code] ?? [];

        $semesterTier = fn (int $semester): int => $semester < $targetSemester
            ? 0
            : ($semester === $targetSemester ? 1 : 2);

        return $remaining
            ->map(fn (CurriculumCourse $assignment): array => $this->recommendation(
                $assignment,
                $targetSemester,
                $programTokens,
                $historyTokens,
                $curriculum,
                $profile,
                $surveySupport[$assignment->course->code] ?? 0,
            ))
            ->sort(function (array $first, array $second) use ($semesterTier): int {
                return [
                    $semesterTier($first['semester']),
                    $first['semester'],
                    -$first['match'],
                    $first['name'],
                ] <=> [
                    $semesterTier($second['semester']),
                    $second['semester'],
                    -$second['match'],
                    $second['name'],
                ];
            })
            ->values()
            ->all();
    }

    public function targetSemester(StudentProfile $profile): int
    {
        return $profile->targetSemester();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function initialPlan(StudentProfile $profile): array
    {
        $assignments = $this->assignments($profile)->keyBy('course_id');

        return $profile->planItems
            ->map(function ($item) use ($assignments): ?array {
                if (! $item->course) {
                    return null;
                }

                $assignment = $assignments->get($item->course_id);
                $category = $assignment?->course_category ?? 'mandatory';

                return [
                    'code' => $item->course->code,
                    'name' => $item->course->name,
                    'category' => $category,
                    'category_label' => $category === 'elective' ? 'Elective' : 'Mandatory',
                    'semester' => $assignment?->recommended_semester,
                    'focus' => $this->focusLabel($category, $assignment?->recommended_semester),
                    'status' => $item->status,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function recommendationsPage(StudentProfile $profile): array
    {
        $recommendations = $this->recommendations($profile);

        return [
            'recommendations' => $recommendations,
            'summary' => [
                'target_semester' => 'Semester '.$this->targetSemester($profile),
                'total_courses' => count($recommendations),
                'mandatory_count' => collect($recommendations)->where('category', 'mandatory')->count(),
                'elective_count' => collect($recommendations)->where('category', 'elective')->count(),
            ],
            'filters' => $this->filters(),
            'initialPlan' => $this->initialPlan($profile),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function studyPlanPage(StudentProfile $profile): array
    {
        return [
            'recommendations' => $this->recommendations($profile),
            'initialPlan' => $this->initialPlan($profile),
            'studyPlan' => [
                'statuses' => config('pathway.study_plan.statuses', ['Planned', 'Priority', 'Backup']),
                'guidance' => config('pathway.study_plan.guidance', []),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function profilePage(StudentProfile $profile): array
    {
        $programs = StudyProgram::query()
            ->with('faculty')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (StudyProgram $program): array => [
                'id' => $program->id,
                'code' => $program->code,
                'name' => $program->name,
                'faculty' => $program->faculty?->name,
            ])
            ->all();

        $assignments = $this->assignments($profile);
        $assignmentsBySlot = $assignments->keyBy('id');
        $slotCounts = $assignments
            ->groupBy(fn (CurriculumCourse $assignment): string => $assignment->recommended_semester.'-'.$assignment->course_id)
            ->map->count();
        $completedCourses = $profile->courses
            ->map(function ($course) use ($assignmentsBySlot, $slotCounts): array {
                $name = $course->course->name;
                $assignment = $assignmentsBySlot->get($course->curriculum_course_id);
                $slotCount = $assignment instanceof CurriculumCourse
                    ? $slotCounts->get($assignment->recommended_semester.'-'.$assignment->course_id, 1)
                    : 1;

                if ($assignment instanceof CurriculumCourse
                    && $assignment->course_category === 'elective'
                    && $course->course->is_placeholder
                    && $slotCount > 1) {
                    $name .= ' '.$assignment->slot;
                }

                return [
                    'course_id' => $course->course_id,
                    'curriculum_course_id' => $course->curriculum_course_id,
                    'code' => $course->course->code,
                    'name' => $name,
                    'semester' => $course->semester_taken,
                    'grade' => $course->grade,
                ];
            })
            ->sortBy([['semester', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        $electiveSelections = $profile->electiveSelections
            ->map(fn ($selection): array => [
                'curriculum_course_id' => $selection->curriculum_course_id,
                'course_id' => $selection->course_id,
                'code' => $selection->course->code,
                'name' => $selection->course->name,
            ])
            ->values()
            ->all();

        return [
            'programs' => $programs,
            'defaults' => [
                'name' => $profile->name,
                'study_program_id' => $profile->study_program_id,
                'study_program' => $profile->studyProgram?->name,
                'target_semester' => $profile->targetSemester(),
                'cohort_year' => $profile->cohort_year,
                'gpa' => $profile->gpa !== null ? (float) $profile->gpa : null,
            ],
            'completed_courses' => $completedCourses,
            'elective_selections' => $electiveSelections,
            'grades' => config('pathway.profile.grades', []),
            'semesters' => config('pathway.profile.semesters', range(1, 8)),
            'catalog' => $this->catalog($profile->studyProgram),
            'catalog_url' => route('course-catalog'),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function catalog(?StudyProgram $program = null): array
    {
        $ownProgramId = $program?->id;

        return $this->curriculum->catalog($program)
            ->map(fn (CurriculumCourse $assignment): array => [
                'id' => $assignment->course_id,
                'code' => $assignment->course->code,
                'name' => $assignment->course->name,
                'semester' => $assignment->recommended_semester,
                'program' => $assignment->curriculum->studyProgram->name,
                'is_own_program' => $assignment->curriculum->study_program_id === $ownProgramId,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(StudentProfile $profile): array
    {
        $assignments = $this->assignments($profile);
        $completedIds = $this->curriculum->completedCourseIds($profile);
        $completedSlots = $profile->courses
            ->whereNotNull('curriculum_course_id')
            ->pluck('curriculum_course_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $curriculum = $this->curriculum->activeCurriculum($profile);
        $totalCourses = $assignments->count();
        $isCompleted = fn (CurriculumCourse $assignment): bool => in_array($assignment->id, $completedSlots, true)
            || in_array($assignment->course_id, $completedIds, true);
        $completedCount = $assignments->filter($isCompleted)->count();
        $progress = $totalCourses > 0 ? (int) round(($completedCount / $totalCourses) * 100) : 0;
        $targetSemester = $profile->targetSemester();

        $semesters = collect(range(1, max(8, (int) $assignments->max('recommended_semester'))))
            ->map(function (int $semester) use ($assignments, $isCompleted, $targetSemester): array {
                $semesterAssignments = $assignments->where('recommended_semester', $semester);

                return [
                    'semester' => $semester,
                    'total' => $semesterAssignments->count(),
                    'completed' => $semesterAssignments->filter($isCompleted)->count(),
                    'state' => $semester < $targetSemester
                        ? 'completed'
                        : ($semester === $targetSemester ? 'current' : 'planned'),
                ];
            })
            ->all();

        $previewPathway = collect($semesters)
            ->map(function (array $semester) use ($assignments): ?array {
                $semesterAssignments = $assignments->where('recommended_semester', $semester['semester']);

                $assignment = $semesterAssignments->firstWhere('course_category', 'mandatory')
                    ?? $semesterAssignments->first();

                if (! $assignment) {
                    return null;
                }

                $tone = match (true) {
                    $semester['semester'] <= 2 => 'foundation',
                    $semester['semester'] <= 6 => 'specialisation',
                    default => 'synthesis',
                };

                return [
                    'semester' => $semester['semester'],
                    'code' => $assignment->course->code,
                    'name' => $assignment->course->name,
                    'tone' => $tone,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return [
            'metrics' => [
                [
                    'label' => 'Current GPA',
                    'value' => $profile->gpa !== null ? number_format((float) $profile->gpa, 2) : '—',
                    'unit' => null,
                    'progress' => $profile->gpa !== null ? (int) round(((float) $profile->gpa / 4) * 100) : 0,
                ],
                [
                    'label' => 'Target semester',
                    'value' => str_pad((string) $targetSemester, 2, '0', STR_PAD_LEFT),
                    'unit' => null,
                    'progress' => null,
                ],
                [
                    'label' => 'Completed courses',
                    'value' => $completedCount,
                    'unit' => 'of '.$totalCourses,
                    'progress' => $progress,
                ],
                [
                    'label' => 'Curriculum progress',
                    'value' => $progress.'%',
                    'unit' => null,
                    'progress' => $progress,
                ],
            ],
            'semesters' => $semesters,
            'previewPathway' => $previewPathway,
            'recommendationPreview' => array_slice($this->recommendations($profile), 0, 3),
            'curriculum' => $curriculum,
            'completedCount' => $completedCount,
            'totalCourses' => $totalCourses,
            'progress' => $progress,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function student(StudentProfile $profile): array
    {
        $program = $profile->studyProgram;

        return [
            'name' => $profile->displayName(),
            'first_name' => $profile->name ? Str::before($profile->name, ' ') : 'You',
            'initials' => $profile->initials(),
            'program' => $program?->name ?? 'Choose a study program',
            'faculty' => $program?->faculty?->name,
            'cohort_year' => $profile->cohort_year,
            'target_semester' => $profile->targetSemester(),
            'gpa' => $profile->gpa !== null ? number_format((float) $profile->gpa, 2) : null,
            'curriculum' => $program?->activeCurriculum?->name ?? 'No active curriculum',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function academicYear(StudentProfile $profile): array
    {
        $label = $profile->academic_year ?: 'Academic year';
        $target = $this->targetSemester($profile);

        return [
            'label' => $label,
            'short' => $label,
            'target_semester' => $target,
            'target_short' => 'Semester '.$target.' · '.$label,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function meta(): array
    {
        return [
            'record_count' => number_format(CurriculumCourse::query()->count()).' curriculum placements',
            'data_period' => 'Active curriculum',
            'course_count' => number_format(Course::query()->where('is_active', true)->where('is_placeholder', false)->count()).' courses',
            'curriculum_count' => number_format(Curriculum::query()->where('is_active', true)->count()).' active curricula',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function filters(): array
    {
        return [
            ['key' => 'all', 'label' => 'All courses'],
            ['key' => 'mandatory', 'label' => 'Mandatory'],
            ['key' => 'elective', 'label' => 'Elective'],
        ];
    }

    /**
     * @param  array<int, string>  $programTokens
     * @param  array<int, string>  $historyTokens
     * @return array<string, mixed>
     */
    private function recommendation(
        CurriculumCourse $assignment,
        int $targetSemester,
        array $programTokens,
        array $historyTokens,
        ?Curriculum $curriculum,
        StudentProfile $profile,
        int $surveyCount,
    ): array {
        $course = $assignment->course;
        $courseTokens = $this->tokens($course->name.' '.$course->code);
        $programMatches = array_values(array_intersect($courseTokens, $programTokens));
        $historyMatches = array_values(array_intersect($courseTokens, $historyTokens));

        $score = $assignment->course_category === 'mandatory' ? 72 : 58;
        $score += min(20, count($programMatches) * 7);
        $score += min(8, count($historyMatches) * 2);
        $score += max(0, 4 - abs($assignment->recommended_semester - $targetSemester));
        $score += min(6, $surveyCount * 2);
        $score = min(98, $score);

        $isOverdue = $assignment->recommended_semester < $targetSemester;

        $priority = match (true) {
            $isOverdue || $assignment->course_category === 'mandatory' => 'High',
            $score >= 85 => 'High',
            $score >= 70 => 'Medium',
            default => 'Low',
        };

        $categoryLabel = $assignment->course_category === 'elective' ? 'Elective' : 'Mandatory';
        $programSummary = $programMatches === []
            ? null
            : 'Program alignment: '.Str::title(implode(', ', array_slice($programMatches, 0, 3))).'.';

        return [
            'course_id' => $course->id,
            'code' => $course->code,
            'name' => $course->name,
            'priority' => $priority,
            'match' => $score,
            'categories' => [$assignment->course_category],
            'category' => $assignment->course_category,
            'category_label' => $categoryLabel,
            'semester' => $assignment->recommended_semester,
            'focus' => $this->focusLabel($assignment->course_category, $assignment->recommended_semester),
            'career_relevance' => $programSummary ?? 'Curriculum requirement',
            'description' => $course->description
                ?: $course->name.' is a '.strtolower($categoryLabel).' course in semester '.$assignment->recommended_semester.' of the '.($curriculum?->name ?? 'active').' curriculum.',
            'prerequisites' => [],
            'next_courses' => [],
            'skills' => [],
            'signal' => $surveyCount > 0
                ? 'Curriculum and survey history'
                : ($historyMatches !== [] ? 'Builds on recorded coursework' : 'Curriculum sequence'),
            'prerequisite_summary' => 'Not stored in the curriculum database.',
            'program' => $profile->studyProgram->name,
        ];
    }

    private function focusLabel(string $category, ?int $semester): string
    {
        $label = $category === 'elective' ? 'Elective' : 'Mandatory';

        return $semester ? 'Semester '.$semester.' · '.$label : $label;
    }

    /**
     * @return array<int, string>
     */
    private function tokens(string $value): array
    {
        $value = Str::lower($value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? '';
        $stopWords = [
            'and', 'the', 'of', 'for', 'in', 'to', 'a', 'an', 'dan', 'di', 'ke', 'dari',
            'course', 'mata', 'kuliah', 'mk', 'konsentrasi', 'pilihan', 'leap', 'minor',
            'sertifikasi', 'certification', 'elective', 'i', 'ii', 'iii', 'iv', 'v', 'vi',
            'vii', 'viii', 'ix', 'x', 's1', 'program', 'studi',
        ];

        return array_values(array_unique(array_diff(
            array_filter(explode(' ', $value)),
            $stopWords,
        )));
    }
}
