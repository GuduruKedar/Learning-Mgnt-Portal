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
        Schema::create('one_credit_courses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('credits')->default(1);
            $table->string('department_id')->nullable();
            $table->string('academic_year', 20)->nullable();
            $table->string('semester', 30)->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('department_id');
            $table->index('status');
        });

        Schema::create('one_credit_course_faculty', function (Blueprint $table) {
            $table->id();
            $table->foreignId('one_credit_course_id')->constrained('one_credit_courses')->cascadeOnDelete();
            $table->foreignId('faculty_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['one_credit_course_id', 'faculty_id'], 'occ_faculty_unique');
        });

        Schema::create('one_credit_course_students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('one_credit_course_id')->constrained('one_credit_courses')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('enrolled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['one_credit_course_id', 'student_id'], 'occ_student_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('one_credit_course_students');
        Schema::dropIfExists('one_credit_course_faculty');
        Schema::dropIfExists('one_credit_courses');
    }
};
