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
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name')->nullable();
            $table->foreignId('study_program_id')->constrained();
            $table->unsignedTinyInteger('current_semester')->default(1);
            $table->unsignedSmallInteger('cohort_year')->nullable();
            $table->string('academic_year', 20)->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->json('interests')->nullable();
            $table->text('goals')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
