<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allow individual study materials inside a One Credit Course to be assigned
     * directly to a specific Learning Step (e.g., 1 PPT + 1 PDF in Step 1).
     */
    public function up(): void
    {
        Schema::table('course_materials', function (Blueprint $table) {
            $table->foreignId('one_credit_step_id')
                ->nullable()
                ->after('one_credit_course_id')
                ->constrained('one_credit_course_steps')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('course_materials', function (Blueprint $table) {
            $table->dropForeign(['one_credit_step_id']);
            $table->dropColumn('one_credit_step_id');
        });
    }
};
