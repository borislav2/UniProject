<?php

use App\Support\NoReplyTime2026;
use Illuminate\Database\Migrations\Migration;

// Без обещан срок за отговор (27.12.2026), и в редакциите от админа. Вижте App\Support\NoReplyTime2026.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        NoReplyTime2026::apply();
    }

    public function down(): void
    {
        // Старите стойности са в `<ключ>:backup-2026-12-27`.
    }
};
