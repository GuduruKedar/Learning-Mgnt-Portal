<?php

use App\Models\OneCreditCourse;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Backfill 8 default learning steps for any existing Value Added Courses
     * that currently have 0 steps configured.
     */
    public function up(): void
    {
        OneCreditCourse::doesntHave('steps')->get()->each(function (OneCreditCourse $course) {
            $course->ensureDefaultSteps();
        });
    }

    public function down(): void
    {
        // Intentionally left non-destructive so faculty-edited steps are preserved.
    }
};
