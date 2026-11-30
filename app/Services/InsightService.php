<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\Faculty;
use App\Models\StudyProgram;

class InsightService
{
    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $sharedCourses = Course::query()
            ->withCount('curricula')
            ->orderByDesc('curricula_count')
            ->orderBy('name')
            ->take(5)
            ->get();

        $maxShared = max(1, (int) $sharedCourses->max('curricula_count'));
        $mandatory = CurriculumCourse::query()->where('course_category', 'mandatory')->count();
        $elective = CurriculumCourse::query()->where('course_category', 'elective')->count();
        $placements = max(1, $mandatory + $elective);

        return [
            'scope' => [
                'faculties' => Faculty::query()->count(),
                'programs' => StudyProgram::query()->count(),
                'courses' => Course::query()->count(),
                'curricula' => Curriculum::query()->count(),
                'placements' => CurriculumCourse::query()->count(),
            ],
            'combinations' => $sharedCourses
                ->map(fn (Course $course): array => [
                    'label' => $course->name,
                    'code' => $course->code,
                    'value' => (int) round(($course->curricula_count / $maxShared) * 100),
                    'note' => $course->curricula_count.' '.($course->curricula_count === 1 ? 'curriculum' : 'curricula'),
                ])
                ->all(),
            'composition' => [
                'mandatory' => $mandatory,
                'elective' => $elective,
                'mandatory_percent' => (int) round(($mandatory / $placements) * 100),
                'elective_percent' => (int) round(($elective / $placements) * 100),
            ],
        ];
    }
}
