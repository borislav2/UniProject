<?php

namespace App\Console\Commands;

use App\Support\Outreach\ReplyReader;
use Illuminate\Console\Command;

class OutreachReplies extends Command
{
    protected $signature = 'creatium:outreach-replies {--dry-run : Само покажи какво би направил, без да записваш нищо и без да маркираш писма като прочетени}';

    protected $description = 'Read replies to outreach emails over IMAP and act on them (stop the follow-up, unsubscribe, bounce, create a lead)';

    public function handle(ReplyReader $reader): int
    {
        if (ReplyReader::boxes() === []) {
            $this->warn('Няма IMAP настройки (OUTREACH_IMAP_HOST или OUTREACH_MAIL_N_IMAP_HOST): нищо не се чете.');

            return self::SUCCESS;
        }

        $rows = $reader->run((bool) $this->option('dry-run'));
        $this->table(['Кутия', 'UID', 'От', 'Резултат', 'Вид', 'Бизнес', 'Грешка'], array_map(fn ($r) => [$r['box'], $r['uid'], $r['from'], $r['result'], $r['kind'], $r['prospect'], $r['error']], $rows));
        $this->info(count($rows) . ' писма разгледани' . ($this->option('dry-run') ? ' (суха проба, нищо не е променено).' : '.'));

        return collect($rows)->contains('result', 'error') ? self::FAILURE : self::SUCCESS;
    }
}
