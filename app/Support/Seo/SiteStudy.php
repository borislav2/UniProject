<?php

namespace App\Support\Seo;

use App\Models\OutreachProspect;
use App\Models\Project;
use App\Support\Admin\BusinessKeys;
use App\Support\Outreach\BusinessSearch;
use App\Support\SiteCheck\Areas;
use App\Support\SiteCheck\IssueCatalog;
use App\Support\SiteCheck\SiteCrawler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * „Какво открихме в проверените сайтове“ (/izsledvane-na-saitove): общи числа от всички записани отчети, без нито едно име или адрес.
 * Източници: projects.site_check_report (безплатната проверка) и outreach_prospects.site_report (личните доклади). Един сайт се брои веднъж,
 * по последния му отчет (домейн без www). Страницата има смисъл и излиза в sitemap и llms-full само от MIN_SITES сайта нагоре;
 * бранш се показва от MIN_INDUSTRY сайта нагоре. Смята се веднъж на 24 часа. Не се връща домейн, имейл или друго, което сочи един сайт.
 */
class SiteStudy
{
    public const MIN_SITES = 30;

    public const MIN_INDUSTRY = 20;

    public const TOP = 10;

    public const INDUSTRY_TOP = 5;

    public const TTL = 86400;

    public const CACHE_KEY = 'site-study:v1';

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** Готовите числа (кеширани за 24 часа). */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::TTL, fn () => self::compute());
    }

    public static function sites(): int
    {
        return (int) self::get()['sites'];
    }

    /** Има ли достатъчно сайтове, за да се покаже страницата. */
    public static function available(): bool
    {
        return self::sites() >= self::MIN_SITES;
    }

    /** Заглавието на проблема за езика на заявката, без броя в скоби („Страници без заглавие за Google“). */
    public static function issueTitle(string $key): string
    {
        $title = SiteCrawler::describe($key, 0)['title'];

        return trim(preg_replace('/\s*\(0\)\s*$/u', '', $title));
    }

    /** Най-късата дата на данните в месец и година на езика на заявката („ноември 2026“). */
    public static function monthLabel(?string $date): string
    {
        if (! $date) {
            return '';
        }
        $c = Carbon::parse($date)->locale(app()->getLocale() === 'en' ? 'en' : 'bg');

        return $c->translatedFormat('F Y');
    }

    /** „през ноември 2026“ или „от октомври 2026 до ноември 2026“ (текстовете са в site('site_study')). */
    public static function period(array $study, array $text): string
    {
        $from = self::monthLabel($study['from']);
        $to = self::monthLabel($study['to']);

        return $from === $to
            ? strtr($text['period_same'] ?? '', [':month' => $from])
            : strtr($text['period_range'] ?? '', [':from' => $from, ':to' => $to]);
    }

    /**
     * Редове за /llms-full.txt: връзка, въведение и трите най-чести проблема. Празен списък, докато няма достатъчно сайтове.
     *
     * @return list<string>
     */
    public static function llmsLines(): array
    {
        if (! self::available()) {
            return [];
        }
        $study = self::get();
        $text = (array) site('site_study');
        $lines = ['[' . ($text['title'] ?? '') . '](' . lroute('website-study') . '). ' . strtr($text['lead'] ?? '', [':n' => $study['sites'], ':period' => self::period($study, $text)]), ''];
        foreach (array_slice($study['top'], 0, 3) as $item) {
            $lines[] = '- ' . self::issueTitle($item['key']) . ', ' . strtr($text['share_of'] ?? '', [':share' => $item['share']]);
        }

        return $lines;
    }

    public static function compute(): array
    {
        $records = self::records();
        $n = count($records);
        $out = ['sites' => $n, 'from' => null, 'to' => null, 'average' => null, 'top' => [], 'areas' => [], 'industries' => [], 'industry_counts' => [], 'computed_at' => now()->toDateString()];
        if ($n === 0) {
            return $out;
        }

        $times = array_column($records, 'at');
        $out['from'] = Carbon::createFromTimestamp(min($times))->toDateString();
        $out['to'] = Carbon::createFromTimestamp(max($times))->toDateString();
        $out['average'] = (int) round(array_sum(array_column($records, 'score')) / $n);
        $out['top'] = self::ranking($records, self::TOP);
        foreach (IssueCatalog::AREAS as $area) {
            $out['areas'][$area] = (int) round(array_sum(array_map(fn ($r) => $r['areas'][$area] ?? 100, $records)) / $n);
        }

        $byIndustry = [];
        foreach ($records as $r) {
            if ($r['industry']) {
                $byIndustry[$r['industry']][] = $r;
            }
        }
        foreach ($byIndustry as $industry => $group) {
            $out['industry_counts'][$industry] = count($group);
            if (count($group) >= self::MIN_INDUSTRY) {
                $out['industries'][] = ['key' => $industry, 'sites' => count($group), 'top' => self::ranking($group, self::INDUSTRY_TOP)];
            }
        }
        usort($out['industries'], fn ($a, $b) => $b['sites'] <=> $a['sites'] ?: strcmp($a['key'], $b['key']));

        return $out;
    }

    /**
     * Най-честите проблеми (само грешки и предупреждения): дял от сайтовете, закръглен до цял процент.
     *
     * @return list<array{key: string, sites: int, share: int}>
     */
    private static function ranking(array $records, int $limit): array
    {
        $count = [];
        foreach ($records as $r) {
            foreach ($r['issues'] as $key) {
                $count[$key] = ($count[$key] ?? 0) + 1;
            }
        }
        uksort($count, fn ($a, $b) => $count[$b] <=> $count[$a] ?: strcmp($a, $b));
        $total = max(1, count($records));
        $rows = [];
        foreach (array_slice($count, 0, $limit, true) as $key => $c) {
            $rows[] = ['key' => $key, 'sites' => $c, 'share' => (int) round($c / $total * 100)];
        }

        return $rows;
    }

    /**
     * По един запис за домейн (последният отчет), с минимума, нужен за числата. Домейнът не излиза от този клас.
     *
     * @return array<string, array{at: int, score: int, issues: list<string>, areas: array<string, int>, industry: ?string}>
     */
    private static function records(): array
    {
        $own = array_filter([BusinessKeys::domain((string) config('app.url'))]);
        $partners = BusinessSearch::partnerCategories();
        $latest = [];
        $industry = [];

        $take = function (?array $report, ?string $domain, mixed $fallbackAt) use (&$latest, $own) {
            if (! $report || ! empty($report['failed']) || ! isset($report['score']) || (int) ($report['crawl']['analyzed'] ?? 0) < 1) {
                return;
            }
            $domain = BusinessKeys::domain($report['domain'] ?? $domain);
            if (! $domain || in_array($domain, $own, true)) {
                return;
            }
            $at = strtotime((string) ($report['checked_at'] ?? '')) ?: ($fallbackAt ? Carbon::parse($fallbackAt)->getTimestamp() : 0);
            if (isset($latest[$domain]) && $latest[$domain]['at'] >= $at) {
                return;
            }
            $issues = [];
            foreach ((array) ($report['issues'] ?? []) as $issue) {
                $key = (string) ($issue['key'] ?? '');
                $severity = $issue['severity'] ?? IssueCatalog::severity($key);
                if ($key !== '' && $severity !== 'notice' && (int) ($issue['count'] ?? 1) > 0) {
                    $issues[$key] = $key;
                }
            }
            $latest[$domain] = [
                'at' => $at, 'score' => (int) $report['score'], 'issues' => array_values($issues), 'industry' => null,
                'areas' => array_map(fn ($a) => $a['score'], Areas::scores($report)),
            ];
        };

        Project::query()->whereNotNull('site_check_report')->select(['id', 'site_check_report', 'created_at'])
            ->chunkById(200, function ($chunk) use ($take) {
                foreach ($chunk as $project) {
                    $take($project->site_check_report, null, $project->created_at);
                }
            });

        OutreachProspect::query()->whereNotNull('site_report')->select(['id', 'website', 'industry', 'site_report', 'site_report_at'])
            ->chunkById(200, function ($chunk) use ($take, &$industry, $partners) {
                foreach ($chunk as $prospect) {
                    $take($prospect->site_report, $prospect->website, $prospect->site_report_at);
                    $domain = BusinessKeys::domain($prospect->site_report['domain'] ?? $prospect->website);
                    $kind = (string) $prospect->industry;
                    if ($domain && isset(BusinessSearch::CATEGORIES[$kind]) && ! in_array($kind, $partners, true)) {
                        $industry[$domain] = $kind;
                    }
                }
            });

        foreach ($industry as $domain => $kind) {
            if (isset($latest[$domain])) {
                $latest[$domain]['industry'] = $kind;
            }
        }

        return $latest;
    }
}
