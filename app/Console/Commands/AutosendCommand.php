<?php

namespace App\Console\Commands;

use App\Support\Outreach\FullAutopilot;
use Illuminate\Console\Command;

/** Ръчно: една стъпка на пълния автопилот за първите писма или дневният преглед. Без cron, както другите. */
class AutosendCommand extends Command
{
    protected $signature = 'creatium:autosend {--digest : Прати дневния преглед в Telegram сега} {--text : Покажи текста на прегледа}';

    protected $description = 'Пълен автопилот за първите писма: една стъпка (само в работно време, ако е включен), или дневен преглед';

    public function handle(): int
    {
        if ($this->option('text')) {
            $this->line(strip_tags(FullAutopilot::digestText()));

            return self::SUCCESS;
        }
        if ($this->option('digest')) {
            $this->info(FullAutopilot::sendDigest() ? 'Прегледът е изпратен.' : 'Прегледът не е изпратен (вече е пратен днес или няма Telegram).');

            return self::SUCCESS;
        }
        if (! FullAutopilot::active()) {
            $this->warn('Пълният автопилот е изключен (OUTREACH_AUTOSEND, настройка, пауза или спиране).');

            return self::SUCCESS;
        }
        $this->line(json_encode(FullAutopilot::tick(force: true), JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}
