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
        return $this->assignmentsForProgram($profile->studyProgram);
    }

    /**
     * @return Collection<int, CurriculumCourse>
     */
    public function assignmentsForProgram(?StudyProgram $program): Collection
    {
        if (! $program?->activeCurriculum) {
            return collect();
        }

        return CurriculumCourse::query()
            ->with('course')
            ->where('curriculum_id', $program->activeCurriculum->id)
            ->orderBy('recommended_semester')
            ->orderBy('course_id')
            ->orderBy('slot')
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
            ->whereHas('course', fn (Builder $query): Builder => $query->where('is_active', true)->where('is_placeholder', false))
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
