<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Curriculum;
use App\Models\CurriculumCourse;
use Illuminate\Database\Seeder;
use RuntimeException;

class CurriculumCourseSeeder extends Seeder
{
    /**
     * Seed the recommended semester, category, and slot for every curriculum course.
     */
    public function run(): void
    {
        $curricula = Curriculum::query()
            ->where('is_active', true)
            ->with('studyProgram:id,code')
            ->get()
            ->keyBy(fn (Curriculum $curriculum): string => $curriculum->studyProgram->code);

        $courseIds = Course::query()->pluck('id', 'name');

        foreach (AcademicData::semesters() as $studyProgramCode => $semesters) {
            $curriculum = $curricula->get($studyProgramCode);

            if ($curriculum === null) {
                throw new RuntimeException(
                    "No active curriculum was found for study program [{$studyProgramCode}].",
                );
            }

            $keptIds = [];

            foreach ($semesters as $semester => $assignments) {
                foreach ($assignments as $assignment) {
                    $courseId = $courseIds->get($assignment['name']);

                    if ($courseId === null) {
                        throw new RuntimeException(
                            "Course [{$assignment['name']}] was not found while seeding study program [{$studyProgramCode}].",
                        );
                    }

                    $slots = max(1, (int) ($assignment['slots'] ?? 1));

                    for ($slot = 1; $slot <= $slots; $slot++) {
                        $placement = CurriculumCourse::updateOrCreate(
                            [
                                'curriculum_id' => $curriculum->id,
                                'course_id' => $courseId,
                                'recommended_semester' => $semester,
                                'slot' => $slot,
                            ],
                            [
                                'course_category' => $assignment['category'],
                                'notes' => null,
                            ],
                        );

                        $keptIds[] = $placement->id;
                    }
                }
            }

            CurriculumCourse::query()
                ->where('curriculum_id', $curriculum->id)
                ->whereNotIn('id', $keptIds)
                ->delete();
        }
    }
}
