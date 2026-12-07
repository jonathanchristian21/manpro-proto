<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudentProfile;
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
    public function recommendations(StudentProfile $profile, int $limit = 8): array
    {
        $assignments = $this->assignments($profile);
        $curriculum = $this->curriculum->activeCurriculum($profile);

        if ($assignments->isEmpty()) {
            return [];
        }

        $completedIds = $this->curriculum->completedCourseIds($profile);
        $currentSemester = max(1, (int) $profile->current_semester);
        $targetSemester = $this->targetSemester($profile);
        $remaining = $assignments->whereNotIn('course_id', $completedIds);
        $backlog = $remaining->where('recommended_semester', '<', $currentSemester);
        $target = $remaining->where('recommended_semester', $targetSemester);

        if ($target->isEmpty()) {
            $nextSemester = $remaining
                ->where('recommended_semester', '>', $targetSemester)
                ->min('recommended_semester');

            $target = $nextSemester
                ? $remaining->where('recommended_semester', $nextSemester)
                : collect();
        }

        $interestTokens = $this->tokens(implode(' ', [
            implode(' ', $profile->interests ?? []),
            (string) $profile->goals,
            $profile->studyProgram->name,
        ]));

        $historyTokens = $this->tokens($profile->courses
            ->map(fn ($course): string => $course->course->name)
            ->implode(' '));
        $surveySupport = config('pathway.survey_course_support')[$profile->studyProgram->code] ?? [];

        return $backlog
            ->merge($target)
            ->map(fn (CurriculumCourse $assignment): array => $this->recommendation(
                $assignment,
                $targetSemester,
                $currentSemester,
                $interestTokens,
                $historyTokens,
                $curriculum,
                $profile,
                $surveySupport[$assignment->course->code] ?? 0,
            ))
            ->sort(function (array $first, array $second) use ($currentSemester): int {
                $firstTier = $first['semester'] < $currentSemester ? 0 : 1;
                $secondTier = $second['semester'] < $currentSemester ? 0 : 1;

                return [
                    $firstTier,
                    $first['semester'],
                    -$first['match'],
                    $first['name'],
                ] <=> [
                    $secondTier,
                    $second['semester'],
                    -$second['match'],
                    $second['name'],
                ];
            })
            ->take($limit)
            ->values()
            ->all();
    }

    public function targetSemester(StudentProfile $profile): int
    {
        $assignments = $this->assignments($profile);
        $completedIds = $this->curriculum->completedCourseIds($profile);
        $currentSemester = max(1, (int) $profile->current_semester);
        $remaining = $assignments->whereNotIn('course_id', $completedIds);

        if ($remaining->where('recommended_semester', '<=', $currentSemester)->isNotEmpty()) {
            return $currentSemester;
        }

        $next = $remaining
            ->where('recommended_semester', '>', $currentSemester)
            ->min('recommended_semester');

        return (int) ($next ?: $currentSemester);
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
        $curriculum = $this->curriculum->activeCurriculum($profile);
        $averageMatch = $recommendations === []
            ? 0
            : (int) round(array_sum(array_column($recommendations, 'match')) / count($recommendations));

        return [
            'recommendations' => $recommendations,
            'summary' => [
                'target_semester' => 'Semester '.$this->targetSemester($profile),
                'total_courses' => count($recommendations),
                'mandatory_count' => collect($recommendations)->where('category', 'mandatory')->count(),
                'elective_count' => collect($recommendations)->where('category', 'elective')->count(),
                'profile_alignment' => $averageMatch.'%',
                'model_note' => $curriculum
                    ? 'Built from '.$curriculum->name.' and your completed courses.'
                    : 'No active curriculum is attached to this study program.',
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
                'max_courses' => (int) config('pathway.study_plan.max_courses', 8),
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

        $completedCourses = $profile->courses
            ->map(fn ($course): array => [
                'course_id' => $course->course_id,
                'code' => $course->course->code,
                'name' => $course->course->name,
                'semester' => $course->semester_taken,
                'grade' => $course->grade,
            ])
            ->sortBy('semester')
            ->values()
            ->all();

        $experience = $profile->experiences
            ->map(fn ($entry): array => [
                'type' => $entry->type,
                'title' => $entry->title,
                'organization' => $entry->organization,
                'start_month' => $entry->start_month,
                'start_year' => $entry->start_year,
                'end_month' => $entry->end_month,
                'end_year' => $entry->end_year,
                'description' => $entry->description,
            ])
            ->values()
            ->all();

        $interests = $profile->interests ?? [];
        $hasAcademicDetails = filled($profile->name)
            && $profile->study_program_id
            && $profile->current_semester
            && filled($profile->academic_year);

        $readinessItems = [
            ['label' => 'Academic details complete', 'done' => $hasAcademicDetails],
            ['label' => 'GPA recorded', 'done' => $profile->gpa !== null],
            ['label' => 'Completed courses recorded', 'done' => $completedCourses !== []],
            ['label' => 'Interests recorded', 'done' => $interests !== []],
            ['label' => 'Experience recorded', 'done' => $experience !== []],
        ];

        $readinessPercent = collect($readinessItems)
            ->sum(fn (array $item): int => $item['done'] ? 20 : 0);

        return [
            'programs' => $programs,
            'defaults' => [
                'name' => $profile->name,
                'study_program_id' => $profile->study_program_id,
                'study_program' => $profile->studyProgram?->name,
                'current_semester' => $profile->current_semester,
                'academic_year' => $profile->academic_year,
                'cohort_year' => $profile->cohort_year,
                'gpa' => $profile->gpa !== null ? (float) $profile->gpa : null,
                'interests' => $interests,
                'goals' => $profile->goals,
            ],
            'completed_courses' => $completedCourses,
            'experience' => $experience,
            'interests' => $interests,
            'readiness' => [
                'percent' => $readinessPercent,
                'items' => $readinessItems,
            ],
            'grades' => config('pathway.profile.grades', []),
            'semesters' => config('pathway.profile.semesters', range(1, 8)),
            'experience_types' => config('pathway.profile.experience_types', []),
            'experience_months' => config('pathway.profile.experience_months', []),
            'experience_years' => config('pathway.profile.experience_years', []),
            'catalog' => $profile->studyProgram ? $this->catalog($profile->studyProgram) : [],
            'catalog_url' => route('study-programs.courses', ['studyProgram' => '__PROGRAM__']),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function catalog(StudyProgram $program): array
    {
        return $this->curriculum->catalog($program)
            ->map(fn (CurriculumCourse $assignment): array => [
                'id' => $assignment->course_id,
                'code' => $assignment->course->code,
                'name' => $assignment->course->name,
                'category' => $assignment->course_category,
                'semester' => $assignment->recommended_semester,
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
        $curriculum = $this->curriculum->activeCurriculum($profile);
        $totalCourses = $assignments->count();
        $completedCount = $assignments->whereIn('course_id', $completedIds)->count();
        $progress = $totalCourses > 0 ? (int) round(($completedCount / $totalCourses) * 100) : 0;

        $semesters = collect(range(1, max(8, (int) $assignments->max('recommended_semester'))))
            ->map(function (int $semester) use ($assignments, $completedIds, $profile): array {
                $semesterAssignments = $assignments->where('recommended_semester', $semester);

                return [
                    'semester' => $semester,
                    'total' => $semesterAssignments->count(),
                    'completed' => $semesterAssignments->whereIn('course_id', $completedIds)->count(),
                    'state' => $semester < $profile->current_semester
                        ? 'completed'
                        : ($semester === $profile->current_semester ? 'current' : 'planned'),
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
                    'note' => $profile->gpa !== null ? 'From your profile' : 'Add your GPA in the profile',
                    'progress' => $profile->gpa !== null ? (int) round(((float) $profile->gpa / 4) * 100) : 0,
                ],
                [
                    'label' => 'Current semester',
                    'value' => str_pad((string) $profile->current_semester, 2, '0', STR_PAD_LEFT),
                    'unit' => null,
                    'note' => $profile->studyProgram?->name ?? 'Choose a study program',
                    'progress' => null,
                ],
                [
                    'label' => 'Completed courses',
                    'value' => $completedCount,
                    'unit' => 'of '.$totalCourses,
                    'note' => 'Curriculum courses recorded',
                    'progress' => $progress,
                ],
                [
                    'label' => 'Curriculum progress',
                    'value' => $progress.'%',
                    'unit' => null,
                    'note' => $curriculum?->name ?? 'No active curriculum',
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
            'semester' => $profile->current_semester,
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
            'course_count' => number_format(Course::query()->where('is_active', true)->count()).' courses',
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
     * @param  array<int, string>  $interestTokens
     * @param  array<int, string>  $historyTokens
     * @return array<string, mixed>
     */
    private function recommendation(
        CurriculumCourse $assignment,
        int $targetSemester,
        int $currentSemester,
        array $interestTokens,
        array $historyTokens,
        ?Curriculum $curriculum,
        StudentProfile $profile,
        int $surveyCount,
    ): array {
        $course = $assignment->course;
        $courseTokens = $this->tokens($course->name.' '.$course->code);
        $interestMatches = array_values(array_intersect($courseTokens, $interestTokens));
        $historyMatches = array_values(array_intersect($courseTokens, $historyTokens));

        $score = $assignment->course_category === 'mandatory' ? 72 : 58;
        $score += min(20, count($interestMatches) * 7);
        $score += min(8, count($historyMatches) * 2);
        $score += max(0, 4 - abs($assignment->recommended_semester - $targetSemester));
        $score += min(6, $surveyCount * 2);
        $score = min(98, $score);

        $isBacklog = $assignment->recommended_semester < $currentSemester;

        $priority = match (true) {
            $isBacklog || $assignment->course_category === 'mandatory' => 'High',
            $score >= 85 => 'High',
            $score >= 70 => 'Medium',
            default => 'Low',
        };

        $categoryLabel = $assignment->course_category === 'elective' ? 'Elective' : 'Mandatory';
        $interestSummary = $interestMatches === []
            ? null
            : 'Interest alignment: '.Str::title(implode(', ', array_slice($interestMatches, 0, 3))).'.';

        $explanation = $interestSummary
            ?? ($assignment->course_category === 'mandatory'
                ? 'Required in semester '.$assignment->recommended_semester.' of the '.($curriculum?->name ?? 'active').' curriculum.'
                : 'Elective option in semester '.$assignment->recommended_semester.' of the '.($curriculum?->name ?? 'active').' curriculum.');

        if ($historyMatches !== []) {
            $explanation .= ' It connects to coursework you have already recorded.';
        }

        if ($surveyCount > 0) {
            $explanation .= ' Also recorded in '.$surveyCount.' survey transcripts from this study program.';
        }

        if ($isBacklog) {
            $explanation .= ' This course belongs to an earlier semester and is still outstanding.';
        }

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
            'career_relevance' => $interestSummary ?? 'Curriculum requirement',
            'explanation' => $explanation,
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
