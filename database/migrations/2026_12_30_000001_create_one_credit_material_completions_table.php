<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track study material completion per student in Value Added Courses
     * so step assessments unlock only after all materials in that step are finished.
     */
    public function up(): void
    {
        Schema::create('one_credit_material_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')
                ->constrained('users')
                ->onDelete('cascade');
            $table->foreignId('course_material_id')
                ->constrained('course_materials')
                ->onDelete('cascade');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'course_material_id'], 'occ_mat_comp_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('one_credit_material_completions');
    }
};
