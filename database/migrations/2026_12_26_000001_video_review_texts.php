<?php

use App\Support\VideoReview2026;
use Illuminate\Database\Migrations\Migration;

// Преглед на собствениците по видео (26.12.2026): новите текстове и в редакциите от админа. Вижте App\Support\VideoReview2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        VideoReview2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `<ключ>:backup-2026-12-26`.
    }
};
