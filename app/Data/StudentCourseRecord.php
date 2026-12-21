<?php

namespace App\Data;

use App\Models\Course;

final class StudentCourseRecord
{
    public function __construct(
        public ?int $curriculum_course_id,
        public int $course_id,
        public int $semester_taken,
        public string $grade,
        public ?Course $course = null,
    ) {}
}
