<?php

namespace App\Console\Commands;

use App\Support\Seo\PackagesTexts2026;
use Illuminate\Console\Command;

class ApplyPackagesTexts extends Command
{
    protected $signature = 'creatium:apply-packages-texts {--apply : Записва (първо пази копие)} {--restore : Връща само сменените от тази команда полета}';

    protected $description = 'Заглавието на /paketi и отговорите с твърди суми в админ записите. Без опции само преглед.';

    public function handle(): int
    {
        if ($this->option('restore')) {
            $restored = PackagesTexts2026::restore();
            $this->info($restored ? 'Върнати  ' . implode(', ', $restored) : 'Няма нищо за връщане.');

            return self::SUCCESS;
        }

        $plan = PackagesTexts2026::plan();
        foreach ($plan as $row) {
            $this->line(sprintf('%-14s %s  %s', $row['key'], $row['locale'], $row['status']));
            if ($row['old'] !== null) {
                $this->line('    било  ' . $row['old']);
            }
            if ($row['status'] === 'change') {
                $this->line('    ще е  ' . $row['new']);
            }
        }
        $todo = collect($plan)->where('status', 'change')->count();
        if (! $this->option('apply')) {
            $this->comment("Само преглед. Нищо не е записано. Полета за промяна $todo. За запис добавете --apply.");

            return self::SUCCESS;
        }
        $changed = PackagesTexts2026::apply();
        $this->info($changed ? 'Записано  ' . implode(', ', $changed) : 'Няма какво да се записва.');
        if ($changed) {
            $this->line('Връщане  php artisan creatium:apply-packages-texts --restore');
        }

        return self::SUCCESS;
    }
}
