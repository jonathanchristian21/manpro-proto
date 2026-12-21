<?php

namespace App\Data;

use App\Models\Course;

final class StudentElectiveSelection
{
    public function __construct(
        public int $curriculum_course_id,
        public int $course_id,
        public ?Course $course = null,
    ) {}
}
