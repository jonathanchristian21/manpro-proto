<?php

namespace App\Services;

use App\Models\StudentProfile;
use App\Models\StudyProgram;
use App\Models\User;

class StudentProfileService
{
    /**
     * Resolve the profile for the single account this application currently serves.
     */
    public function current(): StudentProfile
    {
        $user = User::query()->orderBy('id')->first();
        $profile = StudentProfile::query()
            ->when($user, fn ($query) => $query->where('user_id', $user->id), fn ($query) => $query->whereNull('user_id'))
            ->first();

        if ($profile) {
            return $this->load($profile);
        }

        $program = StudyProgram::query()->where('code', 'BIS')->first()
            ?? StudyProgram::query()->orderBy('name')->firstOrFail();

        $profile = StudentProfile::query()->create([
            'user_id' => $user?->id,
            'name' => $user?->name === 'Test User' ? null : $user?->name,
            'study_program_id' => $program->id,
            'current_semester' => 1,
            'academic_year' => $this->defaultAcademicYear(),
        ]);

        return $this->load($profile);
    }

    public function load(StudentProfile $profile): StudentProfile
    {
        return $profile->load([
            'studyProgram.faculty',
            'studyProgram.activeCurriculum',
            'courses.course',
            'experiences',
            'planItems.course',
        ]);
    }

    public function defaultAcademicYear(): string
    {
        $year = (int) now()->format('Y');
        $startYear = (int) now()->format('n') >= 8 ? $year : $year - 1;

        return $startYear.'/'.($startYear + 1).' Odd';
    }
}
