<?php

namespace App\Console\Commands;

use App\Models\ClientOffer;
use App\Support\OnlineOffers;
use Illuminate\Console\Command;

class SnapshotOffers extends Command
{
    protected $signature = 'creatium:snapshot-offers {--apply : Записва снимките} {--restore : Маха снимките, направени от тази команда}';

    protected $description = 'Замразява съдържанието на вече изпратените онлайн оферти, преди да се сменят пакетите (без опции само преглед)';

    public function handle(): int
    {
        if ($this->option('restore')) {
            $offers = ClientOffer::query()->whereNotNull('snapshot')->get()->filter(fn ($o) => ($o->snapshot['source'] ?? null) === 'backfill');
            $offers->each(fn ($o) => ClientOffer::whereKey($o->id)->toBase()->update(['snapshot' => null]));
            $this->info('Махнати снимки: ' . $offers->count());

            return self::SUCCESS;
        }

        $offers = ClientOffer::query()->whereNull('snapshot')->orderBy('id')->get();
        if (! $this->option('apply')) {
            $this->info('Оферти без снимка: ' . $offers->count() . '. Пуснете с --apply, преди да смените пакетите.');

            return self::SUCCESS;
        }

        $offers->each(fn ($o) => ClientOffer::whereKey($o->id)->toBase()->update([
            'snapshot' => json_encode(OnlineOffers::snapshot($o->package_index, 'backfill'), JSON_UNESCAPED_UNICODE),
        ]));
        $this->info('Записани снимки: ' . $offers->count());

        return self::SUCCESS;
    }
}
