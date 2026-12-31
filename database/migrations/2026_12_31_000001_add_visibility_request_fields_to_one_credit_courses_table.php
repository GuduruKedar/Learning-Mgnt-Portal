<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add Super Admin publish-approval request tracking columns to Value Added Courses.
     */
    public function up(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->string('visibility_request_status', 20)->default('none')->after('is_visible_to_students');
            $table->unsignedBigInteger('visibility_requested_by')->nullable()->after('visibility_request_status');
            $table->timestamp('visibility_requested_at')->nullable()->after('visibility_requested_by');
            $table->unsignedBigInteger('visibility_reviewed_by')->nullable()->after('visibility_requested_at');
            $table->timestamp('visibility_reviewed_at')->nullable()->after('visibility_reviewed_by');
            $table->text('visibility_review_note')->nullable()->after('visibility_reviewed_at');
        });

        DB::table('one_credit_courses')
            ->where('is_visible_to_students', true)
            ->update(['visibility_request_status' => 'approved']);
    }

    public function down(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->dropColumn([
                'visibility_request_status',
                'visibility_requested_by',
                'visibility_requested_at',
                'visibility_reviewed_by',
                'visibility_reviewed_at',
                'visibility_review_note',
            ]);
        });
    }
};
