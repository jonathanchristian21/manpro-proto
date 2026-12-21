<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop tables that are no longer part of the application's persistence model.
     */
    public function up(): void
    {
        foreach ([
            'student_courses',
            'student_elective_selections',
            'study_plan_items',
            'student_experiences',
            'student_profiles',
            'sessions',
            'password_reset_tokens',
            'cache_locks',
            'cache',
            'jobs',
            'job_batches',
            'failed_jobs',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * Reverse the migrations.
     *
     * The dropped tables held ephemeral visitor data and can no longer be restored with their contents.
     */
    public function down(): void {}
};
