<?php

use App\Support\Admin\FirstClients;
use Illuminate\Database\Migrations\Migration;

// Owners (05.12.2026): the goal is 3 subscriptions by the end of January 2027, counted from 05.12.2026.
// Written only when no goal is saved yet, so a goal set in the admin is never overwritten. Weekly targets
// per person stay empty until the owners enter them in Днес. Skipped in tests.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests() || FirstClients::isSet()) {
            return;
        }

        FirstClients::save([
            'subscriptions' => 3,
            'target_date' => '2027-01-31',
            'start_date' => '2026-12-05',
            'weekly' => FirstClients::settings()['weekly'],
        ]);
    }

    public function down(): void
    {
    }
};
