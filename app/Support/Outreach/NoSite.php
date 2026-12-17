<?php

namespace App\Support\Outreach;

use App\Support\SiteCheck\SiteChecker;

/**
 * „Режим без сайт“ (17.12.2026): бизнес без дигитално присъствие. Няма сайт, или „сайтът“ е само страница във Facebook, Instagram,
 * TikTok, визитка в Google (business.site, g.page), каталог или платформа (ProspectChecker::PLATFORM_DOMAINS). Такъв бизнес се обажда,
 * на бизнес със собствен домейн автопилотът в този режим не пише.
 */
class NoSite
{
    /** Освен платформите на ProspectChecker: други социални мрежи и съкратени адреси на Google и Facebook. */
    private const EXTRA = [
        'tiktok.com', 'youtube.com', 'youtu.be', 'twitter.com', 'x.com', 'linkedin.com', 'fb.com', 'fb.me', 'fb.watch',
        'g.page', 'goo.gl', 'maps.app.goo.gl', 'google.bg', 'viber.com', 'wa.me', 'pinterest.com',
    ];

    /** Няма собствен сайт: празен адрес или адрес на социална мрежа, каталог или платформа. */
    public static function isNoSite(?string $website): bool
    {
        $domain = SiteChecker::normalizeDomain($website);
        if (! $domain) {
            return true;
        }
        $host = preg_replace('/^www\./', '', $domain);
        if (ProspectChecker::isPlatform($host)) {
            return true;
        }
        foreach (self::EXTRA as $social) {
            if ($host === $social || str_ends_with($host, '.' . $social)) {
                return true;
            }
        }

        return false;
    }

    /** Адресът, който показваме на човека, ако „сайтът“ е само социална страница (иначе null). */
    public static function pageUrl(?string $website): ?string
    {
        return filled($website) && self::isNoSite($website) ? mb_substr(trim((string) $website), 0, 255) : null;
    }
}
