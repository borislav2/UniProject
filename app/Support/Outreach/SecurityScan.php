<?php

namespace App\Support\Outreach;

use App\Models\OutreachProspect;
use App\Support\Admin\BusinessKeys;
use App\Support\SiteCheck\SecurityProbe;

/**
 * Бърз преглед на сигурността на сайтовете на бизнесите от „Потенциални клиенти“ (само SSL срок и SPF/DMARC,
 * публични данни, без обхождане). Дава на екипа повод за обаждане. Нищо не се изпраща и нищо не се пробва.
 */
class SecurityScan
{
    public const RECHECK_DAYS = 14;

    public const SOON_DAYS = 14;

    public function __construct(private SecurityProbe $probe) {}

    /** Проверява един бизнес. Връща записаното или null, когато няма домейн. */
    public function scan(OutreachProspect $p): ?array
    {
        $domain = BusinessKeys::domain($p->website);
        if (! $domain) {
            return null;
        }
        $host = preg_match('#^https?://([^/]+)#i', (string) $p->website, $m) ? strtolower($m[1]) : $domain;
        $mail = $this->probe->emailAuth($domain);
        $data = [
            'domain' => $domain,
            'ssl_days' => $this->probe->sslDaysLeft($host),
            'mail' => $mail['mail'] ?? null,
            'spf' => $mail['spf'] ?? null,
            'dmarc' => $mail['dmarc'] ?? null,
        ];
        $p->forceFill(['security' => $data, 'security_checked_at' => now()])->saveQuietly();

        return $data;
    }

    /** Следващите за проверка: със сайт, още не отписани, непроверени или проверени преди повече от RECHECK_DAYS дни. */
    public static function pending()
    {
        return OutreachProspect::query()
            ->whereNotNull('website')->where('website', '!=', '')
            ->where('status', '!=', 'unsubscribed')
            ->where(fn ($q) => $q->whereNull('security_checked_at')->orWhere('security_checked_at', '<', now()->subDays(self::RECHECK_DAYS)))
            ->orderByDesc('score')->orderBy('id');
    }

    public function batch(int $limit): int
    {
        $done = 0;
        foreach (self::pending()->limit($limit)->get() as $p) {
            $this->scan($p);
            $done++;
        }

        return $done;
    }

    /** Проблемите на един запис, най-спешният първо: [код, текст]. */
    public static function issues(?array $s): array
    {
        if (! $s) {
            return [];
        }
        $out = [];
        $days = $s['ssl_days'] ?? null;
        if ($days !== null && $days < 0) {
            $out[] = ['ssl_expired', 'SSL сертификатът е изтекъл преди ' . abs($days) . ' ' . (abs($days) === 1 ? 'ден' : 'дни')];
        } elseif ($days !== null && $days <= self::SOON_DAYS) {
            $out[] = ['ssl_expiring', 'SSL сертификатът изтича след ' . $days . ' ' . ($days === 1 ? 'ден' : 'дни')];
        }
        if (($s['mail'] ?? false) && ($s['spf'] ?? true) === false) {
            $out[] = ['no_spf', 'Няма SPF запис за имейла'];
        }
        if (($s['mail'] ?? false) && ($s['dmarc'] ?? true) === false) {
            $out[] = ['no_dmarc', 'Няма DMARC запис за имейла'];
        }

        return $out;
    }

    /** Колкото по-малко, толкова по-спешно. */
    public static function urgency(array $issues): int
    {
        $codes = array_column($issues, 0);

        return in_array('ssl_expired', $codes, true) ? 0 : (in_array('ssl_expiring', $codes, true) ? 1 : (in_array('no_spf', $codes, true) ? 2 : 3));
    }

    /** Записите с поне един проблем, подредени по спешност, после по оценка. @return array<int, array{prospect: OutreachProspect, issues: array}> */
    public static function rows(int $limit = 200): array
    {
        $rows = [];
        OutreachProspect::query()->whereNotNull('security_checked_at')->where('status', '!=', 'unsubscribed')
            ->orderByDesc('score')->limit(2000)->get()
            ->each(function (OutreachProspect $p) use (&$rows) {
                $issues = self::issues($p->security);
                if ($issues) {
                    $rows[] = ['prospect' => $p, 'issues' => $issues, 'urgency' => self::urgency($issues)];
                }
            });
        usort($rows, fn ($a, $b) => [$a['urgency'], -$a['prospect']->score] <=> [$b['urgency'], -$b['prospect']->score]);

        return array_slice($rows, 0, $limit);
    }

    public static function checkedCount(): int
    {
        return OutreachProspect::whereNotNull('security_checked_at')->count();
    }
}
