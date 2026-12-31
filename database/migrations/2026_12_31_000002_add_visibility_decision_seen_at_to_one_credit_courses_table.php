<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track whether the requesting faculty has dismissed/read the Super Admin's decision notification.
     */
    public function up(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->timestamp('visibility_decision_seen_at')->nullable()->after('visibility_review_note');
        });
    }

    public function down(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->dropColumn('visibility_decision_seen_at');
        });
    }
};
