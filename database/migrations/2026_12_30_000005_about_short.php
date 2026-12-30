<?php

use App\Support\AboutShort2026;
use Illuminate\Database\Migrations\Migration;

// Краткото въведение на „За нас“ (30.12.2026). Вижте App\Support\AboutShort2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        AboutShort2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `about:backup-2026-12-30d`.
    }
};
