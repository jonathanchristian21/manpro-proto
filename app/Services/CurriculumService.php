<?php

namespace App\Services;

use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use App\Models\StudentProfile;
use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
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
    public function catalog(?StudyProgram $program = null): Collection
    {
        $preferredCurriculumId = $program?->activeCurriculum?->id;

        return CurriculumCourse::query()
            ->with(['course', 'curriculum.studyProgram'])
            ->whereHas('course', fn (Builder $query): Builder => $query->where('is_active', true))
            ->whereHas('curriculum', fn (Builder $query): Builder => $query->where('is_active', true))
            ->get()
            ->groupBy('course_id')
            ->map(function (Collection $placements) use ($preferredCurriculumId): CurriculumCourse {
                $preferred = $preferredCurriculumId === null
                    ? null
                    : $placements->firstWhere('curriculum_id', $preferredCurriculumId);

                return $preferred
                    ?? $placements->sortBy('recommended_semester')->first();
            })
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
