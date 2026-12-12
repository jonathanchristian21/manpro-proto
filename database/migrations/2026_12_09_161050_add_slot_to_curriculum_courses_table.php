<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('curriculum_courses', function (Blueprint $table) {
            $table->unsignedTinyInteger('slot')->default(1)->after('recommended_semester');

            $table->dropUnique('curriculum_courses_assignment_unique');
            $table->unique(
                ['curriculum_id', 'course_id', 'recommended_semester', 'slot'],
                'curriculum_courses_assignment_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_courses', function (Blueprint $table) {
            $table->dropUnique('curriculum_courses_assignment_unique');
            $table->unique(
                ['curriculum_id', 'course_id', 'recommended_semester'],
                'curriculum_courses_assignment_unique',
            );
            $table->dropColumn('slot');
        });
    }
};
