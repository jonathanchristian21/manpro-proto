<?php

namespace App\Services;

use App\Models\CurriculumCourse;
use App\Models\StudentProfile;

class PathwayService
{
    public function __construct(
        private readonly CurriculumService $curriculum,
        private readonly AcademicPlanService $plan,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(StudentProfile $profile): array
    {
        $assignments = $this->curriculum->assignments($profile);
        $programName = $profile->studyProgram?->name ?? 'Choose a study program';
        $curriculumName = $profile->studyProgram ? 'Kurikulum '.$programName : 'No active curriculum';
        $maxSemester = max(8, (int) $assignments->max('recommended_semester'));

        $completedLookup = array_flip($this->curriculum->completedCourseIds($profile));
        $bySemester = $assignments->groupBy('recommended_semester');
        $nodes = [];

        foreach ($bySemester as $semester => $semesterAssignments) {
            foreach ($semesterAssignments->values() as $lane => $assignment) {
                $nodes[] = $this->node(
                    $assignment,
                    (int) $semester,
                    $lane,
                    $programName,
                    isset($completedLookup[$assignment->course_id]),
                );
            }
        }
        $recommendations = $this->plan->recommendations($profile);

        return [
            'label' => $curriculumName,
            'filters' => $this->plan->filters(),
            'semesters' => collect(range(1, $maxSemester))
                ->map(fn (int $semester): array => [
                    'number' => $semester,
                    'label' => 'Semester '.$semester,
                    'term' => 'Year '.(int) ceil($semester / 2),
                ])
                ->all(),
            'nodes' => $nodes,
            'connections' => [],
            'counts' => [
                'courses' => count($nodes),
                'mandatory' => $assignments->where('course_category', 'mandatory')->count(),
                'elective' => $assignments->where('course_category', 'elective')->count(),
                'semesters' => count($bySemester),
            ],
            'recommendation_ids' => array_column($recommendations, 'course_id'),
            'curriculum' => $curriculumName,
            'program' => $programName,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function node(CurriculumCourse $assignment, int $semester, int $lane, string $programName, bool $completed = false): array
    {
        $category = $assignment->course_category;
        $categoryLabel = $category === 'elective' ? 'Elective' : 'Mandatory';
        $categoryArticle = $category === 'elective' ? 'an' : 'a';

        return [
            'id' => $assignment->course->code.'-'.$semester.'-'.$lane,
            'code' => $assignment->course->code,
            'name' => $assignment->course->name,
            'semester' => $semester,
            'lane' => $lane,
            'categories' => [$category],
            'course_id' => $assignment->course_id,
            'completed' => $completed,
            'category_label' => $categoryLabel,
            'description' => $assignment->course->description
                ?: $assignment->course->name.' is '.$categoryArticle.' '.strtolower($categoryLabel).' course in semester '.$semester.' of the '.$programName.' curriculum.',
            'next_courses' => [],
        ];
    }
}
