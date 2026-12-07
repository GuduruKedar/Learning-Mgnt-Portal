<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow course materials and assignments to belong to either a regular curriculum course
     * or a one-credit course without breaking existing regular-course foreign keys.
     */
    public function up(): void
    {
        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable()->change();
            $table->foreignId('one_credit_course_id')
                ->nullable()
                ->after('course_id')
                ->constrained('one_credit_courses')
                ->onDelete('cascade');
            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->onDelete('cascade');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['course_id']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable()->change();
            $table->foreignId('one_credit_course_id')
                ->nullable()
                ->after('course_id')
                ->constrained('one_credit_courses')
                ->onDelete('cascade');
            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['one_credit_course_id']);
            $table->dropColumn('one_credit_course_id');
            $table->dropForeign(['course_id']);
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable(false)->change();
            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->onDelete('cascade');
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropForeign(['one_credit_course_id']);
            $table->dropColumn('one_credit_course_id');
            $table->dropForeign(['course_id']);
        });

        Schema::table('course_materials', function (Blueprint $table) {
            $table->unsignedBigInteger('course_id')->nullable(false)->change();
            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->onDelete('cascade');
        });
    }
};
