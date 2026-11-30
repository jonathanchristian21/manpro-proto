<?php

namespace App\Models;

use Database\Factories\CurriculumFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'study_program_id',
    'name',
    'version',
    'effective_year',
    'description',
    'is_active',
])]
class Curriculum extends Model
{
    /** @use HasFactory<CurriculumFactory> */
    use HasFactory;

    protected $attributes = [
        'is_active' => true,
    ];

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'curriculum_courses')
            ->using(CurriculumCourse::class)
            ->withPivot(['id', 'recommended_semester', 'course_category', 'notes'])
            ->withTimestamps();
    }

    public function curriculumCourses(): HasMany
    {
        return $this->hasMany(CurriculumCourse::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Curriculum $curriculum): void {
            if (! $curriculum->is_active) {
                return;
            }

            static::query()
                ->where('study_program_id', $curriculum->study_program_id)
                ->when($curriculum->exists, fn (Builder $query) => $query->whereKeyNot($curriculum->getKey()))
                ->update(['is_active' => false]);
        });
    }
}
