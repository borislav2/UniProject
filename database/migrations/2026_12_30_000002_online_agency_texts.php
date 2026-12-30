<?php

use App\Support\OnlineAgency2026;
use Illuminate\Database\Migrations\Migration;

// Онлайн агенция, без град в представянето (30.12.2026), и в редакциите от админа. Вижте App\Support\OnlineAgency2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        OnlineAgency2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `<ключ>:backup-2026-12-30`.
    }
};
