<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ADMIN-PLAN 1.1 и 1.5: личният доклад за сайта на потенциалния клиент (отчет, кога е направен, кога е отворен, поръчана оферта)
 * и каденцията (кога започва, кой отговаря, какво е направено или пропуснато по стъпки).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->json('site_report')->nullable();
            $table->timestamp('site_report_at')->nullable();
            $table->timestamp('report_opened_at')->nullable();
            $table->unsignedInteger('report_open_count')->default(0);
            $table->string('report_offer', 20)->nullable();
            $table->timestamp('report_offer_at')->nullable();
            $table->timestamp('cadence_started_at')->nullable();
            $table->unsignedBigInteger('cadence_started_by')->nullable();
            $table->json('cadence_state')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->dropColumn(['site_report', 'site_report_at', 'report_opened_at', 'report_open_count', 'report_offer', 'report_offer_at', 'cadence_started_at', 'cadence_started_by', 'cadence_state']);
        });
    }
};
