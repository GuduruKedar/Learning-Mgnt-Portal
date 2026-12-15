<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create step-wise structure tables for One Credit Courses so faculty can group
     * course divisions (topics/modules) and assessments into unlockable steps.
     */
    public function up(): void
    {
        Schema::create('one_credit_course_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('one_credit_course_id')
                ->constrained('one_credit_courses')
                ->onDelete('cascade');
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('step_order')->default(1);
            $table->foreignId('created_by')
                ->constrained('users')
                ->onDelete('cascade');
            $table->timestamps();

            $table->index(['one_credit_course_id', 'step_order'], 'occ_steps_course_order_idx');
        });

        Schema::create('one_credit_course_step_divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('step_id')
                ->constrained('one_credit_course_steps')
                ->onDelete('cascade');
            $table->foreignId('one_credit_course_id')
                ->constrained('one_credit_courses')
                ->onDelete('cascade');
            $table->string('division_name', 100);
            $table->timestamps();

            $table->unique(['one_credit_course_id', 'division_name'], 'occ_step_div_unique');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('one_credit_step_id')
                ->nullable()
                ->after('one_credit_course_id')
                ->constrained('one_credit_course_steps')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['one_credit_step_id']);
            $table->dropColumn('one_credit_step_id');
        });

        Schema::dropIfExists('one_credit_course_step_divisions');
        Schema::dropIfExists('one_credit_course_steps');
    }
};
