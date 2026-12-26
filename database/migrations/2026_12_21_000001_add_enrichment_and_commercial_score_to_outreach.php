<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Фаза 1 на подобрението на продажбите (21.12.2026). Само допълнителни полета, всички празни по подразбиране:
 *  - данни от картата, които вече идват в отговора на Serper (оценка, отзиви, вид, часове, адрес в картата);
 *    „няма данни“ е NULL, а нула е записана нула (0 отзива не е същото като непознат брой);
 *  - търговски приоритет на обаждането (число) и потвърдените ръчно сигнали с източник и дата;
 *  - последният резултат от обаждане и кога бизнесът е поискал да не му звъним.
 * Работи в MariaDB и SQLite. Нищо в старите редове не се променя.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['outreach_businesses', 'outreach_calls'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('rating', 2, 1)->nullable();
                $t->unsignedInteger('reviews_count')->nullable();
                $t->string('maps_category', 120)->nullable();
                $t->string('opening_hours', 500)->nullable();
                $t->string('maps_url', 500)->nullable();
                $t->timestamp('enriched_at')->nullable();
            });
        }

        Schema::table('outreach_calls', function (Blueprint $t) {
            $t->unsignedTinyInteger('commercial_score')->nullable()->index();
            $t->json('commercial_signals')->nullable();
            $t->string('last_outcome', 30)->nullable();
            $t->timestamp('do_not_contact_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('outreach_calls', function (Blueprint $t) {
            $t->dropIndex(['commercial_score']);
            $t->dropColumn(['commercial_score', 'commercial_signals', 'last_outcome', 'do_not_contact_at']);
        });
        foreach (['outreach_calls', 'outreach_businesses'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn(['rating', 'reviews_count', 'maps_category', 'opening_hours', 'maps_url', 'enriched_at']);
            });
        }
    }
};
