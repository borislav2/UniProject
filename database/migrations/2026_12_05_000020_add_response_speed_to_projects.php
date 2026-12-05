<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Бързина на отговор (ADMIN-PLAN 2.5): first_viewed_at = кога човек от екипа за пръв път отвори запитването,
 * lead_reminded_at = кога е пратено второто напомняне (най-много едно на запитване).
 * Което вече е прочетено, се брои за отворено: така напомняне не тръгва за стари запитвания.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'first_viewed_at')) {
                $table->timestamp('first_viewed_at')->nullable()->after('read_at');
            }
            if (! Schema::hasColumn('projects', 'lead_reminded_at')) {
                $table->timestamp('lead_reminded_at')->nullable()->after('first_viewed_at');
            }
        });

        DB::table('projects')->whereNull('first_viewed_at')->whereNotNull('read_at')->update(['first_viewed_at' => DB::raw('read_at')]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['first_viewed_at', 'lead_reminded_at']);
        });
    }
};
