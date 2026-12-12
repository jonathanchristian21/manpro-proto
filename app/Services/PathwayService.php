<?php

namespace App\Services;

use App\Models\CurriculumCourse;
use App\Models\StudentCourse;
use App\Models\StudentElectiveSelection;
use App\Models\StudentProfile;
use App\Models\StudyProgram;

class PathwayService
{
    public function __construct(
        private readonly CurriculumService $curriculum,
    ) {}

    /**
     * Build the curriculum board for a profile, optionally previewing another program.
     *
     * @return array<string, mixed>
     */
    public function build(StudentProfile $profile, ?StudyProgram $program = null): array
    {
        $program ??= $profile->studyProgram;
        $assignments = $this->curriculum->assignmentsForProgram($program);

        if (! $program || $assignments->isEmpty()) {
            return $this->empty($program);
        }

        $profile->loadMissing(['courses', 'electiveSelections.course']);

        $completedBySlot = $profile->courses
            ->whereNotNull('curriculum_course_id')
            ->keyBy('curriculum_course_id');
        $completedByCourse = $profile->courses->keyBy('course_id');
        $selections = $profile->electiveSelections->keyBy('curriculum_course_id');
        $slotCounts = $assignments
            ->groupBy(fn (CurriculumCourse $assignment): string => $assignment->recommended_semester.'-'.$assignment->course_id)
            ->map->count();

        $nodes = $assignments
            ->map(function (CurriculumCourse $assignment) use ($completedBySlot, $completedByCourse, $selections, $slotCounts): array {
                $selection = $selections->get($assignment->id);
                $displayCourse = $selection?->course ?? $assignment->course;
                $completed = $completedBySlot->get($assignment->id)
                    ?? $completedByCourse->get($displayCourse->id)
                    ?? ($selection ? $completedByCourse->get($assignment->course_id) : null);
                $slotCount = $slotCounts->get($assignment->recommended_semester.'-'.$assignment->course_id, 1);

                return $this->node($assignment, $displayCourse, $selection, $completed, $slotCount);
            })
            ->values()
            ->all();

        $bySemester = $assignments->groupBy('recommended_semester');
        $maxSemester = max(8, (int) $assignments->max('recommended_semester'));
        $completedCount = collect($nodes)->where('completed', true)->count();
        $total = count($nodes);

        return [
            'label' => $program->name.' curriculum',
            'program' => $program->name,
            'program_id' => $program->id,
            'semesters' => $this->semesters($maxSemester, $nodes, $profile->targetSemester()),
            'nodes' => $nodes,
            'counts' => [
                'courses' => $total,
                'mandatory' => $assignments->where('course_category', 'mandatory')->count(),
                'elective' => $assignments->where('course_category', 'elective')->count(),
                'semesters' => $bySemester->count(),
                'completed' => $completedCount,
                'selected_electives' => $assignments->whereIn('id', $selections->keys()->all())->count(),
                'progress' => $total > 0 ? (int) round(($completedCount / $total) * 100) : 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function node(
        CurriculumCourse $assignment,
        mixed $displayCourse,
        ?StudentElectiveSelection $selection,
        ?StudentCourse $completed,
        int $slotCount,
    ): array {
        $isElective = $assignment->course_category === 'elective';
        $name = $displayCourse->name;

        if ($isElective && ! $selection && $slotCount > 1) {
            $name .= ' '.$assignment->slot;
        }

        return [
            'id' => $assignment->id,
            'curriculum_course_id' => $assignment->id,
            'course_id' => $displayCourse->id,
            'placeholder_course_id' => $assignment->course_id,
            'code' => $displayCourse->code,
            'name' => $name,
            'placeholder_name' => $assignment->course->name,
            'placeholder_code' => $assignment->course->code,
            'semester' => (int) $assignment->recommended_semester,
            'slot' => (int) $assignment->slot,
            'slot_count' => $slotCount,
            'category' => $assignment->course_category,
            'category_label' => $isElective ? 'Elective' : 'Mandatory',
            'is_elective' => $isElective,
            'has_selection' => $selection !== null,
            'selected_course' => $selection ? [
                'course_id' => $selection->course->id,
                'code' => $selection->course->code,
                'name' => $selection->course->name,
            ] : null,
            'completed' => $completed !== null,
            'grade' => $completed?->grade,
            'semester_taken' => $completed?->semester_taken,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<int, array<string, mixed>>
     */
    private function semesters(int $maxSemester, array $nodes, int $targetSemester): array
    {
        $completedBySemester = collect($nodes)
            ->where('completed', true)
            ->countBy('semester');

        return collect(range(1, $maxSemester))
            ->map(fn (int $semester): array => [
                'number' => $semester,
                'label' => 'Semester '.$semester,
                'term' => 'Year '.(int) ceil($semester / 2),
                'state' => $semester < $targetSemester
                    ? 'past'
                    : ($semester === $targetSemester ? 'current' : 'planned'),
                'completed' => (int) $completedBySemester->get($semester, 0),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function empty(?StudyProgram $program): array
    {
        return [
            'label' => $program ? 'No active curriculum' : 'No study program selected',
            'program' => $program?->name ?? 'Choose a study program',
            'program_id' => $program?->id,
            'semesters' => collect(range(1, 8))
                ->map(fn (int $semester): array => [
                    'number' => $semester,
                    'label' => 'Semester '.$semester,
                    'term' => 'Year '.(int) ceil($semester / 2),
                    'state' => 'planned',
                    'completed' => 0,
                ])
                ->all(),
            'nodes' => [],
            'counts' => [
                'courses' => 0,
                'mandatory' => 0,
                'elective' => 0,
                'semesters' => 0,
                'completed' => 0,
                'selected_electives' => 0,
                'progress' => 0,
            ],
        ];
    }
}
