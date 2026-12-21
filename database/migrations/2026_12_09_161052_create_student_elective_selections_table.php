<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_elective_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('curriculum_course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained();
            $table->timestamps();

            $table->unique(
                ['student_profile_id', 'curriculum_course_id'],
                'student_elective_selections_profile_slot_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_elective_selections');
    }
};
