<?php

namespace App\Console\Commands;

use App\Support\Admin\LeadReminders as Reminders;
use Illuminate\Console\Command;

class LeadReminders extends Command
{
    protected $signature = 'creatium:lead-reminders {--dry-run : Само покажи за кои запитвания би тръгнало напомняне} {--ignore-hours : Пусни и извън работното време}';

    protected $description = 'Second Telegram reminder to the on-duty person for new inquiries nobody has opened in 30 minutes';

    public function handle(Reminders $reminders): int
    {
        $rows = $reminders->run((bool) $this->option('dry-run'), (bool) $this->option('ignore-hours'));
        $this->table(['Запитване', 'Създадено', 'Дежурен', 'Ще получи водещ'], $rows->map(fn ($r) => [
            '#' . $r['project']->id . ' ' . $r['project']->name,
            $r['project']->created_at->timezone('Europe/Sofia')->format('d.m H:i'),
            $r['duty']?->name ?? '-',
            $r['assigned'] ? 'да' : 'не',
        ])->all());
        $this->info(($this->option('dry-run') ? 'Суха проба: ' : 'Напомнени: ') . $rows->count() . '.');

        return self::SUCCESS;
    }
}
