<?php

use App\Support\OwnersNotes2026;
use Illuminate\Database\Migrations\Migration;

// Текстът над проектите на началната (30.12.2026). Вижте App\Support\OwnersNotes2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        OwnersNotes2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `home_trust:backup-2026-12-30c`.
    }
};
