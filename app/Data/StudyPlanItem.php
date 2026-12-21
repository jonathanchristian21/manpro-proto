<?php

namespace App\Data;

use App\Models\Course;

final class StudyPlanItem
{
    public function __construct(
        public int $course_id,
        public string $status,
        public ?Course $course = null,
    ) {}
}
