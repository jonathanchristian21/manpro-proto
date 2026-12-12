<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_courses', function (Blueprint $table) {
            $table->foreignId('curriculum_course_id')
                ->nullable()
                ->after('student_profile_id')
                ->constrained('curriculum_courses')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('student_courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('curriculum_course_id');
        });
    }
};
