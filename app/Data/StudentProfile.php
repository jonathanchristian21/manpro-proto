<?php

namespace App\Data;

use App\Models\StudyProgram;
use Illuminate\Support\Collection;

final class StudentProfile
{
    /**
     * @param  Collection<int, StudentCourseRecord>  $courses
     * @param  Collection<int, StudentElectiveSelection>  $electiveSelections
     * @param  Collection<int, StudyPlanItem>  $planItems
     */
    public function __construct(
        public ?string $name = null,
        public ?int $study_program_id = null,
        public int $current_semester = 1,
        public ?int $target_semester = 2,
        public ?int $cohort_year = null,
        public ?string $academic_year = null,
        public ?string $gpa = null,
        public Collection $courses = new Collection,
        public Collection $electiveSelections = new Collection,
        public Collection $planItems = new Collection,
        public ?StudyProgram $studyProgram = null,
    ) {}

    public function initials(): string
    {
        $name = trim((string) $this->name);

        if ($name === '') {
            return 'Y';
        }

        $parts = preg_split('/\s+/', $name) ?: [];
        $initials = array_map(fn (string $part): string => mb_substr($part, 0, 1), array_slice($parts, 0, 2));

        return mb_strtoupper(implode('', $initials));
    }

    public function displayName(): string
    {
        return $this->name ?: 'Your profile';
    }

    public function targetSemester(): int
    {
        $target = $this->target_semester ?? ($this->current_semester + 1);

        return max(1, min(8, $target));
    }
}
