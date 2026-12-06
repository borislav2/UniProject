<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Пълен автопилот за първите писма (Support\Outreach\FullAutopilot): кой е написал черновата (шаблон или Claude), дали писмото е
 * одобрено от охранителите вместо от човек (approved_by остава празно), кога и защо охранителите са отхвърлили чернова,
 * и отметка в client_emails за автоматично изпратените писма (първи и напомняния).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->boolean('approved_auto')->default(false)->index();
            $table->string('draft_source', 12)->nullable();
            $table->timestamp('auto_checked_at')->nullable();
            $table->string('auto_rejected', 300)->nullable();
        });

        Schema::table('client_emails', function (Blueprint $table) {
            $table->boolean('auto')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('client_emails', function (Blueprint $table) {
            $table->dropColumn('auto');
        });
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->dropColumn(['approved_auto', 'draft_source', 'auto_checked_at', 'auto_rejected']);
        });
    }
};
