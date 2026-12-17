<?php

namespace App\Console\Commands;

use App\Support\Outreach\SecurityScan;
use Illuminate\Console\Command;

/** Проверява SSL срока и SPF/DMARC на сайтовете от „Потенциални клиенти“ (публични данни). Нищо не изпраща. */
class SecurityScanProspects extends Command
{
    protected $signature = 'creatium:security-scan {--limit=50 : Най-много толкова сайта}';

    protected $description = 'Check SSL expiry and SPF/DMARC of outreach prospect sites (public data only). Sends nothing.';

    public function handle(SecurityScan $scan): int
    {
        $done = $scan->batch(max(1, (int) $this->option('limit')));
        $this->info("Проверени: {$done}. Остават: " . SecurityScan::pending()->count() . '. Нищо не е изпратено.');

        return self::SUCCESS;
    }
}
