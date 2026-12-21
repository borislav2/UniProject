<?php

use App\Support\HomeHero2026;
use Illuminate\Database\Migrations\Migration;

// SEO фаза 1 (21.12.2026): брандът в заглавието на началната (поправка на 2026_12_21_000010). Вижте App\Support\HomeHero2026.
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
