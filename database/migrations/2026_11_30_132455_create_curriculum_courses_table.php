<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('curriculum_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('recommended_semester');
            $table->unsignedTinyInteger('slot')->default(1);
            $table->enum('course_category', ['mandatory', 'elective']);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['curriculum_id', 'course_id', 'recommended_semester', 'slot'],
                'curriculum_courses_assignment_unique',
            );
            $table->index(['curriculum_id', 'recommended_semester'], 'curriculum_courses_semester_index');
            $table->index('course_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_courses');
    }
};
