<?php

use App\Support\NoTalkDirectly2026;
use Illuminate\Database\Migrations\Migration;

// Без „Говорите направо с нас“ (30.12.2026), и в редакциите от админа. Вижте App\Support\NoTalkDirectly2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        NoTalkDirectly2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `<ключ>:backup-2026-12-30b`.
    }
};
