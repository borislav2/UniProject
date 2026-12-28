<?php

namespace App\Support\Admin;

use App\Models\ClientEmail;
use App\Models\Project;
use Illuminate\Support\Collection;

/**
 * Месечните отчети към клиентите на абонамент: кой още няма изпратен отчет този месец (по София)
 * и какво вече знаем за клиента, за да се попълни шаблонът „Месечен отчет“. Нищо не се измисля:
 * непознатото поле остава празно, а числата идват само от записаните проверки и плащания.
 */
class MonthlyReports
{
    public const TEMPLATE = 'monthly-report';

    /** Колко стара може да е месечната проверка, за да влезе в резултатите. */
    public const CHECK_MAX_DAYS = 45;

    public static function monthLabel(): string
    {
        return now('Europe/Sofia')->locale('bg')->isoFormat('MMMM YYYY');
    }

    /** Абонатите без изпратен (успешно) месечен отчет от началото на месеца. Отчетът се познава по проекта или по имейла. */
    public static function pending(): Collection
    {
        $sent = ClientEmail::where('template', self::TEMPLATE)->whereNotNull('sent_at')
            ->where('sent_at', '>=', now('Europe/Sofia')->startOfMonth()->utc())->get(['project_id', 'to_email']);
        $ids = $sent->pluck('project_id')->filter()->all();
        $emails = $sent->pluck('to_email')->map(fn ($e) => mb_strtolower(trim((string) $e)))->filter()->all();

        return Project::subscribers()->orderBy('name')->get()->reject(
            fn (Project $p) => in_array($p->id, $ids, true) || ($p->client_email && in_array(mb_strtolower(trim($p->client_email)), $emails, true))
        )->values();
    }

    /** Стойностите за полетата на шаблона (само полета, които шаблонът има). */
    public static function prefill(Project $project): array
    {
        $values = ['month' => self::monthLabel(), 'business' => self::business($project)];

        if ($status = self::siteStatus($project)) {
            $values['site_status'] = $status;
        }
        if ($check = self::checkLine($project)) {
            $values['results'] = $check;
        }

        return $values;
    }

    public static function business(Project $project): string
    {
        return trim(str_replace('Запитване от ', '', (string) $project->name));
    }

    /** Състоянието на сайта от наблюдението; празно, ако сайтът още не е проверяван. */
    public static function siteStatus(Project $project): ?string
    {
        if (! $project->monitor_checked_at) {
            return null;
        }
        $problems = SiteMonitor::problems($project);

        return $problems ? implode('; ', $problems) : 'Сайтът работи без прекъсвания'
            . ($project->ssl_expires_at ? ', SSL сертификатът е валиден до ' . $project->ssl_expires_at->format('d.m.Y') : '') . '.';
    }

    /** Оценката от последната месечна проверка (само при включена проверка и скорошен отчет). */
    public static function checkLine(Project $project): ?string
    {
        if (! $project->monthly_check || ! is_array($project->site_check_report) || ! isset($project->site_check_report['score'])) {
            return null;
        }
        $at = $project->site_check_report['checked_at'] ?? null;
        $at = $at ? \Illuminate\Support\Carbon::parse($at) : $project->monthly_check_at;
        if (! $at || $at->lt(now()->subDays(self::CHECK_MAX_DAYS))) {
            return null;
        }

        return 'Оценка на сайта ' . (int) $project->site_check_report['score'] . ' от 100 при проверката от ' . $at->timezone('Europe/Sofia')->format('d.m.Y') . '.';
    }

    /** Редове за екипа (не влизат в имейла): плащане, наблюдение и проверка. */
    public static function facts(Project $project): array
    {
        $lines = [];
        $pay = $project->paymentState();
        $period = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $pay['period'])->locale('bg')->isoFormat('MMMM YYYY');
        $lines[] = match ($pay['state']) {
            'paid' => "Плащане за {$period}: платено.",
            'late' => "Плащане за {$period}: закъснява {$pay['days']} " . ($pay['days'] === 1 ? 'ден' : 'дни') . '.',
            default => "Плащане за {$period}: предстои на {$pay['due']->format('d.m')}.",
        };
        $lines[] = self::siteStatus($project) ? 'Наблюдение на сайта: ' . self::siteStatus($project) : 'Наблюдение на сайта: няма данни.';
        $lines[] = self::checkLine($project) ?: 'Месечна проверка: няма скорошен резултат.';

        return $lines;
    }
}
