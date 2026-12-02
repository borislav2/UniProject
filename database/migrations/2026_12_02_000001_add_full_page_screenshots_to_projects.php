<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Two optional tall full-page screenshots of a client site for /proekti in design G (laptop and phone mock-up that scroll). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('screenshot_full')->nullable()->after('screenshot');
            $table->string('screenshot_mobile')->nullable()->after('screenshot_full');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['screenshot_full', 'screenshot_mobile']);
        });
    }
};
