<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Track whether a visibility request is a 'show' or 'hide' request.
     */
    public function up(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->string('visibility_request_action', 10)->default('show')->after('visibility_request_status');
        });
    }

    public function down(): void
    {
        Schema::table('one_credit_courses', function (Blueprint $table) {
            $table->dropColumn('visibility_request_action');
        });
    }
};
