<?php

use App\Support\HomeHero2026;
use Illuminate\Database\Migrations\Migration;

// SEO фаза 1 (21.12.2026): ново заглавие на началната страница. Вижте App\Support\HomeHero2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        HomeHero2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `home_hero:backup-2026-12-21` и `seo:home:backup-2026-12-21`.
    }
};
