<?php

namespace App\Models;

use Database\Factories\CurriculumCourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use InvalidArgumentException;

#[Fillable(['curriculum_id', 'course_id', 'recommended_semester', 'slot', 'course_category', 'notes'])]
#[Guarded(['id'])]
class CurriculumCourse extends Pivot
{
    /** @use HasFactory<CurriculumCourseFactory> */
    use HasFactory;

    protected $table = 'curriculum_courses';

    public $incrementing = true;

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recommended_semester' => 'integer',
            'slot' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (CurriculumCourse $curriculumCourse): void {
            $semester = $curriculumCourse->recommended_semester;

            if (! is_int($semester) || $semester < 1 || $semester > 14) {
                throw new InvalidArgumentException('The recommended semester must be between 1 and 14.');
            }
        });
    }
}
