<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Засичане на отговорите (ADMIN-PLAN 1.4): последният отговор на бизнеса (кратък откъс, не цялото писмо), видът му, в коя кутия е пристигнал,
 * идентификаторът на писмото (за да не се обработи два пъти) и дата, преди която не пишем второто писмо (автоматичен отговор „отсъствам“).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->string('reply_snippet', 300)->nullable();
            $table->timestamp('replied_at')->nullable()->index();
            $table->string('reply_kind', 20)->nullable()->index();
            $table->string('reply_message_id', 255)->nullable();
            $table->string('reply_mailbox', 8)->nullable();
            $table->timestamp('followup_not_before')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->dropColumn(['reply_snippet', 'replied_at', 'reply_kind', 'reply_message_id', 'reply_mailbox', 'followup_not_before']);
        });
    }
};
