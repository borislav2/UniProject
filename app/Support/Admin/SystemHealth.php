<?php

namespace App\Support\Admin;

use App\Support\Chat\ChatAssistant;
use App\Support\Facebook\FacebookPublisher;
use App\Support\LinkedIn\LinkedInPublisher;
use App\Support\Notify\Telegram;
use App\Support\Outreach\Outreach;
use Illuminate\Support\Carbon;

/**
 * Проверките за „Здраве на системата“: един списък, който ползват страницата и „Днес“ (предупрежденията).
 * Всеки ред е ok / warn / off (по желание) с какво да се направи. Ключове и пароли не се показват.
 */
class SystemHealth
{
    /** @return array<string, list<array{name: string, state: string, text: string, fix: ?string}>> */
    public static function checks(): array
    {

        $checks = [];
        $add = function (string $group, string $name, string $state, string $text, ?string $fix = null) use (&$checks) {
            $checks[$group][] = compact('name', 'state', 'text', 'fix');
        };

        $mailer = config('mail.default');
        $add('Известия', 'Имейл при ново запитване', in_array($mailer, ['log', 'array'], true) ? 'warn' : 'ok',
            in_array($mailer, ['log', 'array'], true) ? "Пощата е „{$mailer}“: писмата не пристигат, запитванията се виждат само в админа." : 'Пращат се до ' . config('creatium.notify_email') . '.',
            in_array($mailer, ['log', 'array'], true) ? 'bash deploy/configure-mail.sh, после php artisan creatium:test-mail' : null);
        $add('Известия', 'Telegram', Telegram::configured() ? 'ok' : 'warn',
            Telegram::configured() ? 'Новите запитвания и кликовете идват в Telegram.' : 'Не е свързан: научавате за запитванията само като отворите админа.',
            Telegram::configured() ? null : 'php artisan creatium:telegram-connect (tools/telegram/README.md)');

        $boxes = \App\Support\Outreach\Mailboxes::overview();
        if (\App\Support\Outreach\Mailboxes::legacy()) {
            $add('Продажби', 'Поща за първи писма', Outreach::configured() ? 'ok' : 'warn',
                Outreach::configured() ? 'Подател: ' . config('creatium.outreach.from_address') . ', до ' . Outreach::dailyLimit() . ' писма на ден.' : 'Не е настроена: писмата до потенциални клиенти са спрени.',
                Outreach::configured() ? null : 'bash deploy/configure-outreach-mail.sh');
        } else {
            $paused = collect($boxes)->filter(fn ($b) => $b['paused_until'])->count();
            $add('Продажби', 'Поща за първи писма', Outreach::configured() && $paused < count($boxes) ? ($paused ? 'warn' : 'ok') : 'warn',
                Outreach::configured() ? count($boxes) . ' кутии, общ таван ' . Outreach::dailyLimit() . ' писма на ден' . ($paused ? ", {$paused} на пауза." : '.') : 'Не е настроена: писмата до потенциални клиенти са спрени.',
                Outreach::configured() ? null : 'bash deploy/configure-outreach-mailboxes.sh');
            foreach ($boxes as $b) {
                $state = ! $b['usable'] ? 'warn' : ($b['paused_until'] ? 'warn' : 'ok');
                $text = ! $b['usable'] ? 'Няма SMTP сървър или адрес.' : sprintf('Днес %d от %d, %s.', $b['sent'], $b['allowed'], $b['before_start'] ? 'загряването започва на ' . $b['start_date'] : 'ден ' . $b['warmup_day'] . ' от загряването');
                if ($b['paused_until']) {
                    $text .= ' На пауза до ' . $b['paused_until']->timezone('Europe/Sofia')->format('d.m H:i') . ($b['paused_reason'] ? ' (' . $b['paused_reason'] . ')' : '') . '.';
                }
                if ($b['last_error']) {
                    $text .= ' Последна грешка: ' . $b['last_error'];
                }
                $add('Продажби', 'Кутия ' . ($b['address'] ?: '#' . $b['id']), $state, $text, ! $b['usable'] ? 'bash deploy/configure-outreach-mailboxes.sh' : ($b['paused_until'] ? 'php artisan creatium:test-mail --mailer=outreach_' . $b['id'] : null));
            }
        }
        // Отговорите на писмата (ADMIN-PLAN 1.4): по една редица на кутия с IMAP. Без IMAP настройки четене няма.
        $replyBoxes = \App\Support\Outreach\ReplyReader::overview();
        if ($replyBoxes === []) {
            $add('Продажби', 'Отговори на писмата', 'off', 'Не се четат автоматично: няма IMAP настройки. Отговорите се отбелязват на ръка.', 'OUTREACH_MAIL_N_IMAP_HOST (или OUTREACH_IMAP_HOST) в .env');
        }
        foreach ($replyBoxes as $rb) {
            $on = (bool) config('creatium.outreach.replies.enabled');
            $state = $rb['error'] ? 'warn' : (! $on ? 'off' : ($rb['connected'] ? 'ok' : 'warn'));
            $text = ! $on ? 'Четенето е изключено (OUTREACH_REPLIES).' : ($rb['connected'] ? 'IMAP свързан, проверена ' . $rb['checked_at']?->timezone('Europe/Sofia')->format('d.m H:i') . '.' : 'IMAP още не е проверяван.');
            if ($rb['bounces']) {
                $text .= ' Върнати писма за ' . config('creatium.outreach.replies.bounce_window_days') . ' дни: ' . $rb['bounces'] . '.';
            }
            if ($rb['error']) {
                $text .= ' Последна грешка: ' . $rb['error'];
            }
            $add('Продажби', 'Отговори ' . ($rb['address'] ?: '#' . $rb['id']), $state, $text, $rb['error'] ? 'php artisan creatium:outreach-replies --dry-run' : null);
        }
        $add('Продажби', 'Търсене в Google Maps', filled(config('services.serper.key')) ? 'ok' : 'off',
            filled(config('services.serper.key')) ? 'Търсенето на бизнеси е през Google Maps.' : 'Без ключ търсенето е в OpenStreetMap (по-малко бизнеси със сайт).', filled(config('services.serper.key')) ? null : 'SERPER_API_KEY в .env');
        $autopilot = \App\Support\Outreach\Autopilot::class;
        $apState = $autopilot::state();
        $apOn = (bool) config('creatium.outreach.autopilot.enabled');
        $apPaused = $apOn && $autopilot::settings()['paused'];
        $apError = $apOn ? ($apState['last_error'] ?? null) : null;
        $apLast = ! empty($apState['last_tick_at']) ? Carbon::parse($apState['last_tick_at'])->timezone('Europe/Sofia')->format('d.m H:i') : null;
        $add('Продажби', 'Автопилот', ! $apOn ? 'off' : ($apError || $apPaused ? 'warn' : 'ok'),
            ! $apOn ? 'Изключен: нищо не се търси само. Нищо не се праща и когато е включен.' : sprintf(
                '%s. Днес %d нови бизнеса от %d, %d търсения от %d (%d страници от Serper)%s.%s',
                $apPaused ? 'На пауза' : 'Работи', $autopilot::newToday(), $autopilot::settings()['daily_new'], $autopilot::searchesToday(false), $autopilot::settings()['daily_searches'], $autopilot::pagesToday(),
                $apLast ? ", последна стъпка {$apLast}" : '', $apError ? ' Последна грешка ' . $apError : ''
            ),
            ! $apOn ? 'OUTREACH_AUTOPILOT=true в .env, после php artisan config:cache' : ($apError ? 'Проверете ключа на Serper (SERPER_API_KEY) и „Автопилот“ в админа' : null));
        $oppOn = \App\Support\Opportunities\Collector::enabled();
        $oppState = \App\Support\Opportunities\Collector::state();
        $oppRows = [];
        $oppErrors = [];
        foreach (\App\Support\Opportunities\Collector::feeds() as $key => $feed) {
            $st = $oppState[$key] ?? [];
            if (empty($st['last_run_at'])) {
                $oppRows[] = $feed->label() . ': още не е пускан';

                continue;
            }
            $at = Carbon::parse($st['last_run_at'])->timezone('Europe/Sofia')->format('d.m H:i');
            $oppRows[] = $feed->label() . ': ' . $at . ', върнати ' . ($st['returned'] ?? 0) . ', съвпаднали ' . ($st['matched'] ?? 0) . ', нови ' . ($st['new'] ?? 0);
            if (! empty($st['last_error'])) {
                $oppErrors[] = $feed->label() . ': ' . $st['last_error'];
            }
        }
        $add('Продажби', 'Възможности', ! $oppOn ? 'off' : ($oppErrors ? 'warn' : 'ok'),
            ! $oppOn ? 'Изключено: поръчките не се събират сами (ръчното добавяне работи). Нищо не се подава и праща само.' : implode('. ', $oppRows) . '.' . ($oppErrors ? ' Грешка: ' . implode('; ', $oppErrors) : ''),
            ! $oppOn ? 'OPPORTUNITIES_ENABLED=true в .env, после php artisan config:cache' : ($oppErrors ? 'php artisan creatium:opportunities (виж грешката горе; повторният опит е автоматично след час)' : null));
        $seoReport = \App\Support\Seo\SiteHealth::latest();
        $seoState = \App\Support\Seo\SiteHealth::state();
        $seoAuto = \App\Support\Seo\SiteHealth::enabled();
        $seoStale = $seoReport && $seoAuto && $seoReport->ran_at->lt(now()->subDays(3));
        $seoState_ = ! $seoReport ? ($seoAuto ? 'warn' : 'off') : ($seoReport->errors > 0 || ! empty($seoState['last_error']) || $seoStale ? 'warn' : 'ok');
        $add('Сайт', 'SEO', $seoState_,
            ! $seoReport ? ($seoAuto ? 'Още няма проверка на сайта: ще се пусне сама при следващо посещение.' : 'Автоматичната проверка е изключена (SEO_HEALTH_AUTO).')
                : 'Последна проверка ' . $seoReport->ran_at->timezone('Europe/Sofia')->format('d.m.Y H:i') . ': оценка ' . $seoReport->score . '/100, грешки ' . $seoReport->errors . ', предупреждения ' . $seoReport->warnings . ', адреси ' . $seoReport->pages . '.'
                . (! empty($seoState['last_error']) ? ' Последна грешка: ' . $seoState['last_error'] : '') . ($seoStale ? ' Проверката е стара: не е пускана над 3 дни.' : ''),
            $seoState_ === 'warn' ? 'Отворете SEO, раздел „SEO здраве“, или пуснете php artisan creatium:seo-health' : null);
        $inEnabled = \App\Support\Seo\IndexNow::enabled();
        $inState = \App\Support\Seo\IndexNow::state();
        $inPending = $inEnabled && config('creatium.blog_enabled') ? \App\Support\Seo\IndexNow::pendingPosts()->count() : 0;
        $inLast = ! empty($inState['last_ok_at']) ? Carbon::parse($inState['last_ok_at'])->timezone('Europe/Sofia')->format('d.m.Y H:i') : null;
        $add('Сайт', 'IndexNow (Bing, ChatGPT търсене)', ! $inEnabled ? 'off' : (! empty($inState['last_error']) ? 'warn' : 'ok'),
            ! $inEnabled ? 'Изключен (INDEXNOW_ENABLED). Новите статии не се подават към Bing.'
                : 'Новите статии се подават сами към Bing, Yandex и Seznam. ' . ($inLast ? 'Последно подаване ' . $inLast . ', ' . ($inState['last_count'] ?? 0) . ' адреса.' : 'Още няма подаване.')
                . ($inPending > 0 ? ' Чакат ' . $inPending . ' статии.' : '') . (! empty($inState['last_error']) ? ' Последна грешка ' . $inState['last_error'] : ''),
            ! empty($inState['last_error']) ? 'Пуснете php artisan creatium:indexnow' : ($inEnabled && ! $inLast ? 'След внедряване пуснете php artisan creatium:indexnow --all' : null));
        $add('Сайт', 'Скорост на телефон в проверката на сайт', filled(config('services.pagespeed.key')) ? 'ok' : 'off',
            filled(config('services.pagespeed.key')) ? 'Отчетът от безплатната проверка включва оценка, LCP, CLS и INP от Google PageSpeed.' : 'По желание. Без ключ отчетът няма оценка за скорост на телефон.',
            filled(config('services.pagespeed.key')) ? null : 'PAGESPEED_API_KEY=... в .env (безплатен ключ от Google Cloud, PageSpeed Insights API)');
        $add('Сайт', 'Защита на формите от ботове', \App\Support\Turnstile::enabled() ? 'ok' : 'warn',
            \App\Support\Turnstile::enabled() ? 'Cloudflare Turnstile проверява формите за контакт, оферта и проверка на сайт.' : 'Само скрито поле и лимит на заявките. Ботове може да пращат запитвания.',
            \App\Support\Turnstile::enabled() ? null : 'TURNSTILE_SITE_KEY=... и TURNSTILE_SECRET_KEY=... в .env (безплатно от dash.cloudflare.com → Turnstile), после php artisan config:cache');
        $add('Продажби', 'Проверка на имейли (Reoon)', filled(config('services.reoon.key')) ? 'ok' : 'off',
            filled(config('services.reoon.key')) ? 'Имейлите се проверяват през Reoon.' : 'По желание. Без него се проверява само дали домейнът приема поща.');

        $chat = ChatAssistant::providerName();
        $add('Сайт', 'Чат Крео', ! config('creatium.chat.enabled') ? 'off' : ($chat ? 'ok' : 'warn'),
            ! config('creatium.chat.enabled') ? 'Чатът е изключен (CHAT_ENABLED).' : ($chat ? "Отговаря с AI ({$chat})." : 'Няма AI ключ: Крео отговаря само от честите въпроси.'),
            config('creatium.chat.enabled') && ! $chat ? 'MISTRAL_API_KEY или ANTHROPIC_API_KEY в .env' : null);
        $paused = FacebookPublisher::paused();
        $add('Сайт', 'Блог във Facebook', ! FacebookPublisher::configured() ? 'off' : ($paused ? 'warn' : 'ok'),
            ! FacebookPublisher::configured() ? 'Не е свързан: статиите не излизат във Facebook сами.' : ($paused ? 'Спряно временно: ' . $paused : 'Статиите излизат автоматично.'),
            ! FacebookPublisher::configured() || $paused ? 'php artisan creatium:facebook-connect (tools/facebook/README.md)' : null);
        $liDays = LinkedInPublisher::daysLeft();
        $liPaused = LinkedInPublisher::paused();
        $liState = ! LinkedInPublisher::configured() ? 'off' : (LinkedInPublisher::expired() || $liPaused || ($liDays !== null && $liDays < 10) ? 'warn' : 'ok');
        $add('Сайт', 'Блог в LinkedIn', $liState,
            match (true) {
                ! LinkedInPublisher::configured() => 'Не е свързан: статиите не излизат в LinkedIn сами.',
                LinkedInPublisher::expired() => 'Ключът е изтекъл на ' . LinkedInPublisher::expiresOn()->format('d.m.Y') . ': статиите не излизат.',
                (bool) $liPaused => 'Спряно временно: ' . $liPaused,
                $liDays === null => 'Статиите излизат автоматично (няма записана дата на изтичане на ключа).',
                $liDays < 10 => "Ключът изтича след {$liDays} " . ($liDays === 1 ? 'ден' : 'дни') . ': подновете го.',
                default => "Статиите излизат автоматично, ключът изтича след {$liDays} дни.",
            },
            $liState !== 'ok' ? 'php artisan creatium:linkedin-connect (tools/linkedin/README.md)' : null);
        $add('Сайт', 'Google Tag Manager', filled(config('creatium.gtm_id')) ? 'ok' : 'warn',
            filled(config('creatium.gtm_id')) ? 'Контейнер ' . config('creatium.gtm_id') . ', зарежда се след съгласие.' : 'Няма GTM: няма статистика и рекламно проследяване.');
        $sites = SiteMonitor::watched()->get();
        $broken = $sites->filter(fn ($p) => SiteMonitor::problems($p))->count();
        $add('Сайт', 'Сайтове на клиенти', $broken ? 'warn' : ($sites->isEmpty() ? 'off' : 'ok'),
            $sites->isEmpty() ? 'Няма клиенти на абонамент със сайт за наблюдение.' : "Наблюдават се {$sites->count()}, с проблем: {$broken}.");

        $add('Сървър', 'Режим', app()->isProduction() && config('app.debug') ? 'warn' : 'ok',
            app()->environment() . (config('app.debug') ? ', с показване на грешки' : ''), app()->isProduction() && config('app.debug') ? 'APP_DEBUG=false в .env' : null);
        $add('Сървър', 'Адрес', str_starts_with(config('app.url'), 'https://') ? 'ok' : 'warn', config('app.url'));
        $build = public_path('build/manifest.json');
        $add('Сървър', 'Последно качване', is_file($build) ? 'ok' : 'warn', is_file($build) ? Carbon::createFromTimestamp(filemtime($build))->timezone('Europe/Sofia')->format('d.m.Y H:i') : 'Няма build (npm run build).');
        $free = @disk_free_space(base_path());
        $add('Сървър', 'Свободно място', $free === false ? 'off' : ($free < 1024 ** 3 ? 'warn' : 'ok'), $free === false ? 'Не може да се провери.' : number_format($free / 1024 ** 3, 1, ',', ' ') . ' GB');
        $add('Сървър', 'Запис в storage', is_writable(storage_path('logs')) ? 'ok' : 'warn', is_writable(storage_path('logs')) ? 'Наред.' : 'Няма права за запис в storage/logs.');
        $backups = is_readable('/var/backups/creatium') ? glob('/var/backups/creatium/db-*.sql.gz') : null;
        $last = $backups ? max(array_map('filemtime', $backups)) : null;
        $add('Сървър', 'Резервно копие', $backups === null ? 'off' : ($last && $last > now()->subDays(2)->timestamp ? 'ok' : 'warn'),
            $backups === null ? 'Не се вижда оттук (/var/backups/creatium). Проверете с bash deploy/backup.sh.' : ($last ? 'Последно: ' . Carbon::createFromTimestamp($last)->timezone('Europe/Sofia')->format('d.m.Y H:i') : 'Няма копия.'),
            $backups !== null && (! $last || $last < now()->subDays(2)->timestamp) ? 'bash deploy/backup.sh (и ежедневно в cron на root)' : null);

        return $checks;
    }

    /**
     * „Готовност за продажби“: само настройките от config, нищо не се праща и не се пише. Всеки ред казва на български
     * какво липсва и коя настройка или команда го оправя (без стойности на ключове).
     *
     * @return list<array{name: string, ok: bool, text: string, fix: ?string}>
     */
    public static function salesReadiness(): array
    {
        $row = fn (string $name, bool $ok, string $okText, string $missing, string $fix) => ['name' => $name, 'ok' => $ok, 'text' => $ok ? $okText : $missing, 'fix' => $ok ? null : $fix];

        return [
            $row('Поща за първите писма', Outreach::configured(),
                'Отделната поща за писма до потенциални клиенти е настроена.',
                'Няма настроена отделна поща: писмата до потенциални клиенти не могат да тръгнат.',
                'bash deploy/configure-outreach-mail.sh (задава OUTREACH_MAIL_* в .env), после php artisan config:cache и php artisan creatium:test-mail'),
            $row('Търсене в Google Maps', filled(config('services.serper.key')),
                'Търсенето на бизнеси е през Google Maps.',
                'Няма ключ за Google Maps: търсенето е в OpenStreetMap и намира по-малко бизнеси със сайт.',
                'SERPER_API_KEY=... в .env, после php artisan config:cache'),
            $row('Автопилот', (bool) config('creatium.outreach.autopilot.enabled'),
                'Автопилотът е включен и подготвя чернови за одобрение (нищо не се праща без човек).',
                'Автопилотът е изключен: никой не търси и не подготвя нови потенциални клиенти сам.',
                'OUTREACH_AUTOPILOT=true в .env, после php artisan config:cache; плановете са в „Автопилот“ в админа'),
            $row('Telegram', Telegram::configured(),
                'Новите запитвания и кликовете идват в Telegram.',
                'Telegram не е свързан: за запитване или клик научавате само ако отворите админа.',
                'php artisan creatium:telegram-connect (tools/telegram/README.md)'),
            $row('Защита на формите', \App\Support\Turnstile::enabled(),
                'Cloudflare Turnstile пази формите от ботове.',
                'Формите нямат Turnstile: ботове могат да пращат фалшиви запитвания.',
                'TURNSTILE_SITE_KEY=... и TURNSTILE_SECRET_KEY=... в .env, после php artisan config:cache'),
            $row('Писма след проверка на сайт', (bool) config('creatium.site_check.followups.enabled'),
                'Три кратки писма след проверката на сайт са включени.',
                'Писмата след проверката са изключени: хората, поискали проверка, не получават напомняне.',
                'SITE_CHECK_FOLLOWUPS=true в .env, после php artisan config:cache'),
            $row('Отзиви в Google', (int) config('creatium.google_reviews.count') > 0,
                'Броят отзиви е въведен, рейтингът може да се показва.',
                'Още няма въведени отзиви: рейтингът не се показва на сайта (така е правилно, докато няма реални отзиви).',
                'GOOGLE_REVIEWS_COUNT=..., GOOGLE_REVIEWS_RATING=... и GOOGLE_REVIEWS_URL=... в .env, после php artisan config:cache'),
        ];
    }

    /** Само предупрежденията (state = warn), плоско, за „Днес“. */
    public static function warnings(): array
    {
        return collect(self::checks())->flatMap(fn ($rows, $group) => collect($rows)->where('state', 'warn')->map(fn ($r) => $r + ['group' => $group]))->values()->all();
    }
}
