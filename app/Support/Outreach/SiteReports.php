<?php

namespace App\Support\Outreach;

use App\Models\OutreachProspect;
use App\Support\SiteCheck\Areas;
use App\Support\SiteCheck\SendSiteCheckReport;
use App\Support\SiteCheck\SiteAudit;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

/**
 * Личен доклад за сайта на потенциалния клиент (ADMIN-PLAN 1.1). Преди чернова на писмо (автопилотът) или с бутона „Направи доклад“
 * се пуска същата проверка като безплатната (SiteAudit::run, със същите лимити за обхождане) и отчетът се пази при бизнеса.
 * Един доклад на бизнес за 30 дни. Писмото води към подписаната страница /doklad/{prospect} (OutreachReportController).
 * Нищо не се твърди за позиции: докладът показва само каквото проверката е намерила.
 */
class SiteReports
{
    /** Домейнът на сайта (без www), или null без сайт. */
    public static function domain(OutreachProspect $prospect): ?string
    {
        $host = $prospect->website ? parse_url((string) $prospect->website, PHP_URL_HOST) : null;

        return $host ? preg_replace('/^www\./', '', strtolower($host)) : null;
    }

    /** Има записан доклад с оценка (неуспешен опит не се брои). */
    public static function has(OutreachProspect $prospect): bool
    {
        return is_array($prospect->site_report) && isset($prospect->site_report['score']);
    }

    /** Докладът е правен през последните report.days дни (успешен или не). */
    public static function recent(OutreachProspect $prospect): bool
    {
        return $prospect->site_report_at && $prospect->site_report_at->gt(now()->subDays((int) config('creatium.outreach.report.days', 30)));
    }

    /** На такъв бизнес се прави доклад: има сайт, може да му се пише по имейл и не е агенция партньор. */
    public static function eligible(OutreachProspect $prospect): bool
    {
        return (bool) config('creatium.outreach.report.enabled') && self::domain($prospect) !== null && ! $prospect->isPartner() && $prospect->canBeEmailed();
    }

    /** Трябва ли да се пусне проверка сега: годен е и няма доклад за последните 30 дни (неуспешен опит се повтаря след един ден). */
    public static function pending(OutreachProspect $prospect): bool
    {
        if (! self::eligible($prospect)) {
            return false;
        }
        if (self::has($prospect)) {
            return ! self::recent($prospect);
        }

        return ! $prospect->site_report_at || $prospect->site_report_at->lt(now()->subDay());
    }

    /**
     * Пуска проверката и записва отчета. Връща true при успех. Не хвърля: счупена проверка се записва като опит (повтаря се след ден).
     * Резултатът е на езика на писмото на бизнеса, за да се чете така и на страницата.
     */
    public static function generate(OutreachProspect $prospect): bool
    {
        if (! self::pending($prospect)) {
            return false;
        }
        $domain = self::domain($prospect);
        $locale = app()->getLocale();
        if (function_exists('set_time_limit')) {
            @set_time_limit((int) config('creatium.site_check.crawl_seconds', 60) + 120);
        }

        try {
            app()->setLocale($prospect->mailLanguage());
            $report = app(SiteAudit::class)->run($domain);
        } catch (\Throwable $e) {
            Log::warning('Outreach site report failed: ' . $e->getMessage(), ['prospect_id' => $prospect->id, 'domain' => $domain]);
            $report = null;
        } finally {
            app()->setLocale($locale);
        }

        $ok = is_array($report) && ($report['reachable'] ?? false) && isset($report['score']);
        // Опитът се записва и когато не е успял, за да не се мъчим със същия сайт при всяка стъпка.
        $prospect->forceFill([
            'site_report' => $ok ? SendSiteCheckReport::stored($report, $domain, false) : $prospect->site_report,
            'site_report_at' => now(),
        ])->save();

        return $ok;
    }

    /** Подписаният адрес на страницата с доклада, на езика на писмото (валиден report.link_days дни). */
    public static function url(OutreachProspect $prospect, ?string $locale = null): string
    {
        $locale ??= $prospect->mailLanguage();

        return URL::temporarySignedRoute(($locale === 'en' ? 'en.' : '') . 'outreach.report', now()->addDays((int) config('creatium.outreach.report.link_days', 60)), ['prospect' => $prospect->id]);
    }

    /** Трите най-важни неща: [severity, area, title, detail, ...] от SiteAudit::items(). */
    public static function top(OutreachProspect $prospect, int $n = 3): array
    {
        return self::has($prospect) ? Areas::top(SiteAudit::items($prospect->site_report + ['reachable' => true]), $n) : [];
    }

    /** Заглавията на проверките, които са наред (най-много $n). */
    public static function fine(OutreachProspect $prospect, int $n = 6): array
    {
        if (! self::has($prospect)) {
            return [];
        }
        $report = $prospect->site_report;
        $schemaProblem = collect($report['issues'] ?? [])->contains(fn ($i) => str_starts_with((string) ($i['key'] ?? ''), 'schema_'));

        return collect($report['checks'] ?? [])->where('status', 'ok')
            ->reject(fn ($c) => $schemaProblem && ($c['key'] ?? null) === 'schema')
            ->pluck('title')->filter()->take($n)->values()->all();
    }

    /** Кратко за админа: „оценка 54, 03.12“. */
    public static function summary(OutreachProspect $prospect): ?string
    {
        if (! self::has($prospect)) {
            return null;
        }

        return 'оценка ' . (int) $prospect->site_report['score'] . ', ' . $prospect->site_report_at?->timezone('Europe/Sofia')->format('d.m');
    }
}
