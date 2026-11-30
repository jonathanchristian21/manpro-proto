<?php

namespace App\Services;

use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use Illuminate\Support\Collection;

class CurriculumService
{
    /**
     * @return Collection<int, CurriculumCourse>
     */
    public function assignments(StudentProfile $profile): Collection
    {
        $curriculum = $profile->studyProgram?->activeCurriculum;

        if (! $curriculum) {
            return collect();
        }

        return CurriculumCourse::query()
            ->with('course')
            ->where('curriculum_id', $curriculum->id)
            ->orderBy('recommended_semester')
            ->orderBy('course_id')
            ->get();
    }

    /**
     * @return Collection<int, CurriculumCourse>
     */
    public function catalog(StudyProgram $program): Collection
    {
        $curriculum = $program->activeCurriculum;

        if (! $curriculum) {
            return collect();
        }

        return CurriculumCourse::query()
            ->with('course')
            ->where('curriculum_id', $curriculum->id)
            ->get()
            ->sortBy(fn (CurriculumCourse $assignment): string => str_pad((string) $assignment->recommended_semester, 2, '0', STR_PAD_LEFT).' '.$assignment->course->name)
            ->values();
    }

    public function activeCurriculum(StudentProfile $profile): ?Curriculum
    {
        return $profile->studyProgram?->activeCurriculum;
    }

    /**
     * @return array<int, int>
     */
    public function completedCourseIds(StudentProfile $profile): array
    {
        return $profile->courses
            ->pluck('course_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
