<?php

namespace App\Models;

use Database\Factories\StudentExperienceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'student_profile_id',
    'type',
    'title',
    'organization',
    'start_month',
    'start_year',
    'end_month',
    'end_year',
    'description',
])]
class StudentExperience extends Model
{
    /** @use HasFactory<StudentExperienceFactory> */
    use HasFactory;

    public function studentProfile(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_year' => 'integer',
            'end_year' => 'integer',
        ];
    }
}
