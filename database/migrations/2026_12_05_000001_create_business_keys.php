<?php

use App\Support\Admin\BusinessKeys;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// „Един бизнес, едно място“ (05.12.2026): индекс на домейните и телефонните номера на потенциалните клиенти, обажданията,
// LinkedIn и запитванията (App\Support\Admin\BusinessKeys / BusinessMatch), плюс причина за пропускане в лога на автопилота.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_keys', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 8);
            $table->string('key', 190);
            $table->string('owner_type', 12);
            $table->unsignedBigInteger('owner_id');
            $table->unique(['kind', 'key', 'owner_type', 'owner_id']);
            $table->index(['owner_type', 'owner_id']);
        });

        Schema::table('outreach_businesses', function (Blueprint $table) {
            $table->string('skip_reason', 250)->nullable()->after('processed_at');
        });
        Schema::table('outreach_prospects', function (Blueprint $table) {
            $table->string('skip_reason', 250)->nullable()->after('check_note');
        });

        BusinessKeys::rebuildAll();
    }

    public function down(): void
    {
        Schema::table('outreach_prospects', fn (Blueprint $table) => $table->dropColumn('skip_reason'));
        Schema::table('outreach_businesses', fn (Blueprint $table) => $table->dropColumn('skip_reason'));
        Schema::dropIfExists('business_keys');
    }
};
