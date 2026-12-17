<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Режим „без сайт“ (17.12.2026): обаждане, намерено от автопилота за бизнес без собствен сайт.
        // no_site = белегът за филтъра и за „Днес“; score = подредба в опашката (0 за всички по-стари); site_url = социалната страница, ако има такава.
        Schema::table('outreach_calls', function (Blueprint $table) {
            $table->boolean('no_site')->default(false)->index();
            $table->unsignedSmallInteger('score')->default(0);
            $table->string('site_url', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('outreach_calls', function (Blueprint $table) {
            $table->dropIndex(['no_site']);
            $table->dropColumn(['no_site', 'score', 'site_url']);
        });
    }
};
