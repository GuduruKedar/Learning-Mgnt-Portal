<?php

use App\Models\OneCreditCourse;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add faculty-controlled student visibility flag to Value Added Courses.
     * Courses start hidden (false) until faculty prepares the step content and enables visibility.
     */
    public function up(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->boolean('is_visible_to_students')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->dropColumn('is_visible_to_students');
        });
    }
};
