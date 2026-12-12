<?php

namespace App\Models;

use Database\Factories\StudentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
    'study_program_id',
    'current_semester',
    'target_semester',
    'cohort_year',
    'academic_year',
    'gpa',
])]
class StudentProfile extends Model
{
    /** @use HasFactory<StudentProfileFactory> */
    use HasFactory;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(StudentCourse::class);
    }

    public function electiveSelections(): HasMany
    {
        return $this->hasMany(StudentElectiveSelection::class);
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class);
    }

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
        $target = $this->target_semester ?? ((int) $this->current_semester + 1);

        return max(1, min(8, (int) $target));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'current_semester' => 'integer',
            'target_semester' => 'integer',
            'cohort_year' => 'integer',
            'gpa' => 'decimal:2',
        ];
    }
}
