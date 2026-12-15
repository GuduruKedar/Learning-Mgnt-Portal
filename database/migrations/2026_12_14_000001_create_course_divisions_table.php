<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Store faculty-created custom material divisions per regular course or one-credit course,
     * while preserving all predefined CourseMaterial::DIVISIONS as defaults.
     */
    public function up(): void
    {
        Schema::create('course_divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->nullable()->constrained('courses')->onDelete('cascade');
            $table->foreignId('one_credit_course_id')->nullable()->constrained('one_credit_courses')->onDelete('cascade');
            $table->foreignId('staff_id')->constrained('users')->onDelete('cascade');
            $table->string('name', 100);
            $table->timestamps();

            $table->index(['course_id', 'name']);
            $table->index(['one_credit_course_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_divisions');
    }
};
