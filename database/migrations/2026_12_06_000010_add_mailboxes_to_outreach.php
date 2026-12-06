<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Няколко пощенски кутии за писма до потенциални клиенти: коя кутия е писала на бизнеса (напомнянето е от същата),
 * от коя кутия е всяко изпратено писмо, и опашка за одобрени писма, които чакат реда си (пауза между писмата от една кутия).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->string('mailbox', 8)->nullable();
            $table->timestamp('send_queued_at')->nullable()->index();
            $table->json('send_queue')->nullable();
            $table->string('send_queue_error', 300)->nullable();
        });

        Schema::table('client_emails', function (Blueprint $table) {
            $table->string('mailbox', 8)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('client_emails', function (Blueprint $table) {
            $table->dropColumn('mailbox');
        });
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->dropColumn(['mailbox', 'send_queued_at', 'send_queue', 'send_queue_error']);
        });
    }
};
