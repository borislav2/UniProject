<?php

namespace App\Support\Admin;

use App\Models\LinkedinProspect;
use App\Models\OutreachCall;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Support\Outreach\EmailFinder;
use App\Support\Phone;
use App\Support\SiteCheck\SiteChecker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Ключовете, по които един бизнес се познава на няколко места: домейн (без www и схема) и телефон (само цифрите,
 * в международен вид през Phone::international, затова 0888 12 34 56 и +359 888 123 456 са един ключ).
 * Пазят се в таблицата business_keys (kind, key, owner_type, owner_id), за да се търси по индекс, а не с LIKE по четири таблици.
 */
class BusinessKeys
{
    public const OWNERS = [
        OutreachProspect::class => 'prospect',
        OutreachCall::class => 'call',
        LinkedinProspect::class => 'linkedin',
        Project::class => 'project',
    ];

    /** Колоните, чиято промяна изисква ново изчисляване. */
    private const COLUMNS = [
        'prospect' => ['website', 'email', 'phone', 'country'],
        'call' => ['phone', 'country', 'source_url'],
        'linkedin' => ['website', 'email', 'phone'],
        'project' => ['website_url', 'client_email', 'client_phone'],
    ];

    /** Адреси на карти и мрежи, които не са сайт на бизнеса (не се броят за домейн). */
    private const SKIP_HOSTS = ['google.com', 'goo.gl', 'g.page', 'openstreetmap.org', 'linkedin.com', 'maps.app.goo.gl', 'bing.com'];

    /** Платформи, където сайтът на бизнеса е страница на платформата: ключ е домейнът плюс първата част от пътя. */
    private const PATH_HOSTS = ['facebook.com', 'fb.com', 'instagram.com', 'tiktok.com', 'youtube.com'];

    public static function ownerType(Model $model): ?string
    {
        return self::OWNERS[$model::class] ?? null;
    }

    /** @return list<string> */
    public static function columns(Model $model): array
    {
        return self::COLUMNS[self::ownerType($model)] ?? [];
    }

    /** Домейнът на адрес или имейл: малки букви, без схема, път и www. За страница във Facebook и подобни: домейн и първата част от пътя. */
    public static function domain(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (str_contains($value, '@') && ! str_contains($value, '/')) {
            $value = substr($value, strrpos($value, '@') + 1);
        }
        $host = SiteChecker::normalizeDomain($value);
        if (! $host) {
            return null;
        }
        $host = preg_replace('/^www\./', '', $host);
        $root = implode('.', array_slice(explode('.', $host), -2));
        if (in_array($root, self::SKIP_HOSTS, true)) {
            return null;
        }
        if (in_array($root, self::PATH_HOSTS, true)) {
            $path = parse_url(str_contains($value, '://') ? $value : 'http://' . $value, PHP_URL_PATH);
            $first = strtolower(trim(explode('/', trim((string) $path, '/'))[0] ?? ''));

            return $first !== '' ? ($root === 'fb.com' ? 'facebook.com' : $root) . '/' . $first : null;
        }

        return $host;
    }

    /** Домейнът на имейл, само ако е на самия бизнес (не abv.bg, gmail.com…). */
    public static function emailDomain(?string $email): ?string
    {
        $domain = self::domain($email);

        return $domain && ! in_array($domain, EmailFinder::FREE_MAIL, true) ? $domain : null;
    }

    /** Международният номер само с цифри, или null за твърде къс или дълъг низ. */
    public static function phone(?string $phone, ?string $market = null): ?string
    {
        $digits = Phone::international($phone, $market);

        return $digits && strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : null;
    }

    /** Всички номера от поле, в което може да има няколко („0888 1; 02 123 456“). @return list<string> */
    public static function phones(?string $field, ?string $market = null): array
    {
        return collect(preg_split('/[;,\/]/', (string) $field))
            ->map(fn ($p) => self::phone(trim($p), $market))->filter()->unique()->values()->all();
    }

    /** @return list<array{0: string, 1: string}> двойки [kind, key] */
    public static function for(Model $model): array
    {
        $keys = [];
        $add = function (string $kind, ?string $key) use (&$keys) {
            if ($key !== null && $key !== '') {
                $keys[$kind . '|' . $key] = [$kind, $key];
            }
        };

        switch (self::ownerType($model)) {
            case 'prospect':
                $add('domain', self::domain($model->website));
                $add('domain', self::emailDomain($model->email));
                foreach (self::phones($model->phone, $model->country) as $p) {
                    $add('phone', $p);
                }
                break;
            case 'call':
                $add('domain', self::domain($model->source_url));
                foreach (self::phones($model->phone, $model->country) as $p) {
                    $add('phone', $p);
                }
                break;
            case 'linkedin':
                $add('domain', self::domain($model->website));
                $add('domain', self::emailDomain($model->email));
                foreach (self::phones($model->phone) as $p) {
                    $add('phone', $p);
                }
                break;
            case 'project':
                $add('domain', self::domain($model->website_url));
                $add('domain', self::emailDomain($model->client_email));
                foreach (self::phones($model->client_phone) as $p) {
                    $add('phone', $p);
                }
                break;
        }

        return array_values($keys);
    }

    public static function reindex(Model $model): void
    {
        $type = self::ownerType($model);
        if (! $type || ! $model->getKey()) {
            return;
        }
        DB::table('business_keys')->where('owner_type', $type)->where('owner_id', $model->getKey())->delete();
        $rows = array_map(fn ($k) => ['kind' => $k[0], 'key' => mb_substr($k[1], 0, 190), 'owner_type' => $type, 'owner_id' => $model->getKey()], self::for($model));
        if ($rows) {
            DB::table('business_keys')->insertOrIgnore($rows);
        }
    }

    public static function forget(Model $model): void
    {
        if ($type = self::ownerType($model)) {
            DB::table('business_keys')->where('owner_type', $type)->where('owner_id', $model->getKey())->delete();
        }
    }

    /** Строи индекса наново от четирите таблици (миграцията и, при нужда, ръчно). */
    public static function rebuildAll(): void
    {
        DB::table('business_keys')->delete();
        foreach (array_keys(self::OWNERS) as $class) {
            $class::query()->orderBy('id')->chunkById(500, function ($models) {
                foreach ($models as $model) {
                    self::reindex($model);
                }
            });
        }
    }
}
