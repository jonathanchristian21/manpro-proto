<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('student_experiences');

        Schema::table('student_profiles', function (Blueprint $table) {
            $table->dropColumn(['interests', 'goals']);
        });
    }

    public function down(): void
    {
        Schema::table('student_profiles', function (Blueprint $table) {
            $table->json('interests')->nullable();
            $table->text('goals')->nullable();
        });

        Schema::create('student_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('title');
            $table->string('organization');
            $table->string('start_month', 3);
            $table->unsignedSmallInteger('start_year');
            $table->string('end_month', 3);
            $table->unsignedSmallInteger('end_year');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }
};
