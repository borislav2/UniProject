<?php

namespace App\Console\Commands;

use App\Support\Outreach\Sender;
use Illuminate\Console\Command;

class OutreachQueue extends Command
{
    protected $signature = 'creatium:outreach-queue {--ignore-hours : Прати и извън 08:00 до 20:00 (София)} {--max= : Най-много писма при това пускане}';

    protected $description = 'Send approved outreach letters that are waiting for their mailbox spacing (the site does this on visits; this is the manual way)';

    public function handle(): int
    {
        $r = Sender::flushQueued((bool) $this->option('ignore-hours'), $this->option('max') !== null ? (int) $this->option('max') : null);
        $this->info("Изпратени: {$r['sent']}, още чакат: {$r['waiting']}, върнати в „За одобрение“: {$r['returned']}.");

        return self::SUCCESS;
    }
}
