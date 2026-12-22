<?php

// Съдържание на публичния сайт на Creatium Lab (landing page + контакти).
// Редактирайте тук, за да смените текстове, цени и услуги без да пипате Blade файловете.
// Английската версия на текстовете е в config/creatium_en.php (същите ключове). Ако ключ липсва там, ползва се този.

return [
    'scheduler' => filter_var(env('CREATIUM_SCHEDULER', false), FILTER_VALIDATE_BOOLEAN),

    'contact' => [
        // TODO: сменете с реалните данни на бизнеса (или задайте в .env)
        'email' => env('CREATIUM_EMAIL', 'info@creatiumlab.com'),
        // Телефони за връзка (CREATIUM_PHONES в .env, разделени със запетая, ги заменя).
        'phones' => array_values(array_filter(array_map('trim', explode(',', (string) env('CREATIUM_PHONES', '+359 895 457 247, +359 877 200 546'))))),
        'city' => env('CREATIUM_CITY', 'София'),
        // Страницата във Facebook (CREATIUM_FACEBOOK_URL): връзка във футъра и блога и sameAs в данните за Google.
        // CREATIUM_FACEBOOK_URL= (празно) я скрива. Линкът за споделяне от приложението води към страницата.
        'facebook' => env('CREATIUM_FACEBOOK_URL', 'https://www.facebook.com/profile.php?id=61595819339267'),
        // Страницата на фирмата в LinkedIn (CREATIUM_LINKEDIN_URL): само sameAs в данните за Google, докато собствениците не я създадат е празно.
        'linkedin' => env('CREATIUM_LINKEDIN_URL') ?: null,
        // Google Business профилът (CREATIUM_GOOGLE_BUSINESS_URL, owners 25.11.2026): sameAs в данните за Google и връзка в /llms-full.txt.
        'google_business' => env('CREATIUM_GOOGLE_BUSINESS_URL', 'https://maps.app.goo.gl/vkBxxnC33SqBRcDH7') ?: null,
    ],

    // Чатът на сайта (AI асистент с Claude, без ANTHROPIC_API_KEY отговаря от честите въпроси).
    'chat' => [
        'enabled' => (bool) env('CHAT_ENABLED', true),
        // Кой AI отговаря: auto (Claude, ако има ANTHROPIC_API_KEY, иначе Mistral с MISTRAL_API_KEY), anthropic или mistral.
        'provider' => env('CHAT_PROVIDER') ?: 'auto',
        // Колко съобщения от посетители на ден минават през Claude (над тях отговаря от честите въпроси).
        'daily_limit' => (int) env('CHAT_DAILY_LIMIT', 300),
        'max_messages' => 30,
        'retention_days' => 30,
    ],

    // Оценката на Creatium Lab в Google. Показва се на началната страница едва когато има отзиви
    // (GOOGLE_REVIEWS_COUNT > 0). Попълва се ръчно от профила в Google Business, никога с измислени числа.
    'google_reviews' => [
        'rating' => (float) env('GOOGLE_REVIEWS_RATING', 0),
        'count' => (int) env('GOOGLE_REVIEWS_COUNT', 0),
        'url' => env('GOOGLE_REVIEWS_URL'),
    ],

    // Google Tag Manager. По подразбиране е включен само в production; GTM_ID= (празно) в .env го изключва.
    // Аналитиката и пикселите (GA4, Meta) се настройват в GTM, Clarity е в кода (clarity_id по-долу), и тръгват само след съгласие в банера (Consent Mode v2).
    'gtm_id' => (function () {
        $id = (string) env('GTM_ID', env('APP_ENV') === 'production' ? 'GTM-5FWFH2B7' : '');

        return preg_match('/^GTM-[A-Z0-9]{4,12}$/', $id) ? $id : null;
    })(),

    // Microsoft Clarity (за Владимир, 21.11.2026): зарежда се от кода, но само след съгласие за аналитични бисквитки в банера
    // и само когато има GTM (банерът е там). По подразбиране само в production; CLARITY_ID= (празно) в .env го изключва.
    'clarity_id' => (function () {
        $id = (string) env('CLARITY_ID', env('APP_ENV') === 'production' ? 'z4gl536rzv' : '');

        return preg_match('/^[a-z0-9]{6,20}$/', $id) ? $id : null;
    })(),

    // Код за потвърждение в Google Search Console (метод „HTML tag“). Не е нужен, ако домейнът е потвърден през DNS.
    'google_site_verification' => preg_match('/^[A-Za-z0-9_-]{10,100}$/', (string) env('GOOGLE_SITE_VERIFICATION')) ? (string) env('GOOGLE_SITE_VERIFICATION') : null,

    // Кодове за потвърждение в Bing Webmaster Tools (метод „HTML Meta Tag“), по един таг за всеки акаунт.
    // Не махайте кодовете, иначе потвърждението пада. BING_SITE_VERIFICATION добавя още кодове (със запетая);
    // BING_SITE_VERIFICATION= (празно) изключва всички.
    'bing_site_verification' => (function () {
        $builtIn = ['A903648D9DC376E5148713950DAF4D25', 'B58AE7F5ECB72BF413DDE741CBF38418'];
        $env = env('BING_SITE_VERIFICATION');
        if ($env !== null && trim((string) $env) === '') {
            return [];
        }
        $codes = array_merge($builtIn, array_map('trim', explode(',', (string) $env)));

        return array_values(array_unique(array_map('strtoupper', array_filter($codes, fn ($c) => preg_match('/^[A-Fa-f0-9]{32}$/', $c)))));
    })(),

    // Бисквитките по категории, които се зареждат през GTM след съгласие. Показват се в Политиката за бисквитките.
    // Ако добавите или махнете инструмент в GTM, обновете списъка тук.
    'cookies' => [
        'analytics' => [
            ['name' => '_ga, _ga_*', 'provider' => 'Google Analytics 4 (Google Ireland Ltd.)', 'purpose' => 'Брои посещенията и показва кои страници се четат и откъде идват посетителите', 'duration' => 'до 2 години'],
            ['name' => '_clck, _clsk', 'provider' => 'Microsoft Clarity (Microsoft Ireland Operations Ltd.)', 'purpose' => 'Показва как се използва страницата (кликове, превъртане), за да оправяме неудобните места', 'duration' => 'до 1 година / 1 ден'],
        ],
        'marketing' => [
            ['name' => '_fbp, _fbc', 'provider' => 'Meta Pixel (Meta Platforms Ireland Ltd.)', 'purpose' => 'Измерва посещенията и запитванията, дошли от рекламите ни', 'duration' => 'до 90 дни'],
            ['name' => '_gcl_au', 'provider' => 'Google Ads (Google Ireland Ltd.)', 'purpose' => 'Измерва запитванията, дошли от рекламите ни в Google', 'duration' => 'до 90 дни'],
        ],
    ],

    // Консултация във формата за контакт: клиентът избира работен ден и час (българско време).
    // Заетите часове (от други запитвания) не могат да се изберат. Празници не се изключват автоматично.
    'booking' => [
        'days' => 10, // колко работни дни напред, като се започне от утре
        'times' => ['10:00', '11:00', '12:00', '14:00', '15:00', '16:00'],
        'minutes' => 30,
        'timezone' => 'Europe/Sofia',
    ],

    // Първи писма до бизнеси, намерени от Harvey (админ: „Потенциални клиенти“). Пращат се през пощенския
    // профил 'outreach' (config/mail.php) от отделен домейн; без него изпращането е спряно.
    'outreach' => [
        'from_address' => env('OUTREACH_MAIL_FROM'),
        'from_name' => env('OUTREACH_MAIL_FROM_NAME', 'Creatium Lab'),
        // Общ таван на писмата на ден (всички кутии заедно). Реалното число е по-малкото от него и сбора на оставащите квоти на кутиите
        // (виж mailboxes и warmup). Собствениците го вдигат от „Автопилот“ (outreach_settings, най-много 500); 20 по подразбиране, за да не се промени нищо.
        'daily_limit' => (int) env('OUTREACH_DAILY_LIMIT', 20),
        // Няколко пощенски кутии на отделен домейн за пращане. OUTREACH_MAILBOXES=1,2,3 и за всяка N: OUTREACH_MAIL_N_HOST, _PORT, _USERNAME,
        // _PASSWORD, _ENCRYPTION (tls|ssl|none), _FROM_ADDRESS, _FROM_NAME, _SIGNER (име в подписа на писмото), _DAILY_MAX (100), _START_DATE (Y-m-d,
        // начало на загряването). Тук няма пароли: SMTP пощите (outreach_N) се строят в config/mail.php. Без списък остава старата единична
        // поща `outreach` (from_address, from_name по-горе) като кутия „0“, без загряване и без пауза между писмата.
        'mailboxes' => (static function () {
            $list = [];
            $ids = array_filter(array_map('trim', explode(',', (string) env('OUTREACH_MAILBOXES', ''))), fn ($n) => preg_match('/^[1-9]\d{0,2}$/', $n) === 1);
            foreach (array_unique($ids) as $n) {
                $address = env("OUTREACH_MAIL_{$n}_FROM_ADDRESS") ?: env("OUTREACH_MAIL_{$n}_USERNAME");
                if (! filled($address)) {
                    continue;
                }
                $list[] = [
                    'id' => (string) $n,
                    'mailer' => "outreach_{$n}",
                    'address' => (string) $address,
                    'name' => (string) (env("OUTREACH_MAIL_{$n}_FROM_NAME") ?: env('OUTREACH_MAIL_FROM_NAME', 'Creatium Lab')),
                    'signer' => filled(env("OUTREACH_MAIL_{$n}_SIGNER")) ? (string) env("OUTREACH_MAIL_{$n}_SIGNER") : null,
                    'daily_max' => max(1, (int) (env("OUTREACH_MAIL_{$n}_DAILY_MAX") ?: 100)),
                    'start_date' => filled(env("OUTREACH_MAIL_{$n}_START_DATE")) ? (string) env("OUTREACH_MAIL_{$n}_START_DATE") : null,
                ];
            }

            return $list;
        })(),
        // Загряване на нова кутия: позволено днес = min(daily_max, start + step * цялата част от (дни от START_DATE / every_days)).
        // Без START_DATE дните се броят от първото писмо от кутията (а още неползвана започва от start).
        'warmup' => [
            'start' => max(1, (int) env('OUTREACH_WARMUP_START', 10)),
            'step' => max(0, (int) env('OUTREACH_WARMUP_STEP', 10)),
            'every_days' => max(1, (int) env('OUTREACH_WARMUP_EVERY_DAYS', 3)),
        ],
        // Най-малко толкова секунди между две писма от една и съща кутия (не се прилага за старата единична поща).
        'spacing_seconds' => max(0, (int) env('OUTREACH_SPACING_SECONDS', 90)),
        // Здраве на кутия: ако неуспешните пращания за window_days са над max_failure_rate от опитите (поне min_attempts опита) или последните
        // consecutive_failures са подред неуспешни, кутията е на пауза pause_hours часа. Писмата, чакащи ред, излизат от кутиите чрез опашка.
        'mailbox_health' => ['window_days' => 3, 'max_failure_rate' => 0.03, 'min_attempts' => 20, 'consecutive_failures' => 5, 'pause_hours' => 48],
        // Одобрени писма, които още не могат да излязат (пауза между писмата): пращат се от посещенията на сайта между 08:00 и 20:00 (София).
        'send_queue' => [
            'auto' => (bool) env('OUTREACH_QUEUE_AUTO', env('APP_ENV') === 'production'),
            'expire_days' => 2,
            'per_tick' => 5,
        ],
        // Засичане на отговорите (ADMIN-PLAN 1.4): IMAP четене на входящата кутия на всяка пощенска кутия (данните са в config/mail.php, outreach_imap), без пароли тук.
        // Без OUTREACH_IMAP_HOST / OUTREACH_MAIL_N_IMAP_HOST нищо не се чете. Върви само в production (OUTREACH_REPLIES), от посещенията на сайта, най-много на interval_minutes.
        'replies' => [
            'enabled' => (bool) env('OUTREACH_REPLIES', env('APP_ENV') === 'production'),
            'interval_minutes' => 10,
            'lookback_days' => 14,
            'per_run' => 40,
            'body_chars' => 2000,
            'snippet_chars' => 300,
            'out_of_office_postpone_days' => 7,
            'bounce_window_days' => 3,
        ],
        // След колко дни без отговор може да се прати едно (последно) напомняне. Брои се в дневния лимит.
        'followup_after_days' => (int) env('OUTREACH_FOLLOWUP_DAYS', 4),
        // Списъкът, който Harvey на сървъра изнася всеки ден (deploy/harvey/install-harvey.sh).
        'harvey_csv' => env('OUTREACH_HARVEY_CSV', storage_path('app/harvey/prospects.csv')),
        // Бизнесите без сайт с телефон, за обаждане (tools/harvey/export_no_website.py).
        'harvey_no_website_csv' => env('OUTREACH_HARVEY_NO_WEBSITE_CSV', storage_path('app/harvey/no-website.csv')),
        // Имейлите, публикувани на сайтовете на бизнесите (tools/harvey/find_site_emails.py); внасят се заедно с harvey_csv.
        'harvey_site_emails_csv' => env('OUTREACH_HARVEY_SITE_EMAILS_CSV', storage_path('app/harvey/site-emails.csv')),
        // Търсенето взима само бизнеси със сайт и намерен имейл. true = тези без имейл, но с телефон, отиват в списъка за обаждане.
        'search_call_list' => (bool) env('OUTREACH_SEARCH_CALL_LIST', false),
        // Целта за обаждания на ден в брояча на „Без сайт (за обаждане)“.
        'daily_call_goal' => (int) env('OUTREACH_DAILY_CALL_GOAL', 40),
        // Покани в LinkedIn на ден (LinkedIn пуска около 100 на седмица). Брояч в „Потенциални клиенти“ → „LinkedIn“.
        'linkedin_daily_invites' => (int) env('OUTREACH_LINKEDIN_DAILY_INVITES', 15),

        // Оценка на потенциалните клиенти 0 до 100 (App\Support\Outreach\LeadScore). Всяка тежест е в точки.
        'scoring' => [
            // Нужда от нас: точки за всяка находка на проверката на сайта (най-много три се пазят), с таван.
            'need_fail' => 18,
            'need_warn' => 9,
            'need_max' => 50,
            // Сайтът още не е проверен: средна нужда, за да не падне на дъното.
            'need_unchecked' => 15,
            // Качество на имейла.
            'email' => ['verified' => 20, 'published' => 16, 'risky' => 6, 'guess' => 0],
            'phone' => 8,
            // Колко пасва видът бизнес на услугите ни (местни услуги, на които сайтът и Google носят клиенти).
            'category' => [
                'dentist' => 12, 'beauty' => 12, 'hairdresser' => 12, 'physiotherapy' => 12, 'car_repair' => 12, 'builder' => 12,
                'veterinary' => 11, 'fitness' => 10, 'restaurant' => 8, 'hotel' => 8, 'cafe' => 7, 'lawyer' => 8, 'accountant' => 8,
                'agency' => 12, 'web_agency' => 12,
            ],
            'category_default' => 4,
            // Приоритет на пазара: къде искаме да продаваме първо.
            'market' => ['bg' => 10, 'gb' => 8, 'ie' => 8, 'nl' => 5],
            // Голяма платформа или каталог вместо собствен сайт.
            'platform_penalty' => 60,
        ],

        // Личен доклад за сайта на потенциалния клиент (ADMIN-PLAN 1.1): един доклад на бизнес за толкова дни, най-много per_step нови
        // доклада на стъпка на автопилота (всеки е пълна проверка на сайта, SiteAudit::run), връзката в писмото е подписана за link_days дни.
        // OUTREACH_REPORTS=false ги спира (phpunit.xml: тестовете не пускат проверки към външни сайтове).
        'report' => [
            'enabled' => (bool) env('OUTREACH_REPORTS', true),
            'days' => 30,
            'per_step' => max(0, (int) env('OUTREACH_REPORTS_PER_STEP', 2)),
            'link_days' => 60,
        ],

        // Каденция вместо две писма (ADMIN-PLAN 1.5): стъпките по дни от първото писмо. Нищо не излиза само, всяка стъпка е задача в „Днес“.
        // Деня на напомнянето е followup_after_days; променя се от „Автопилот“ (outreach_settings, ключ cadence). overdue_days = колко дни
        // след срока една неотбелязана стъпка още се показва.
        'cadence' => [
            'overdue_days' => 10,
            'steps' => [
                'linkedin' => ['day' => 2, 'enabled' => true],
                'followup' => ['day' => null, 'enabled' => true],
                'call' => ['day' => 7, 'enabled' => true],
            ],
        ],

        // Пълен автопилот (Support\Outreach\FullAutopilot): по желание сам одобрява и праща първите писма и напомнянето, ако минат ВСИЧКИ охранители.
        // Изключен по подразбиране. OUTREACH_AUTOSEND=true в .env на сървъра е аварийният ключ: без него от екрана „Автопилот“ не може да се включи.
        // Настройките (включване, писма от Claude, праг, рисковани адреси, партньори, уикенд) са в outreach_settings ключ full_autopilot.
        'full_autopilot' => [
            'enabled' => (bool) env('OUTREACH_AUTOSEND', false),
            // Най-малка оценка на бизнеса (LeadScore) за автоматично писмо; от екрана се променя.
            'min_score' => (int) env('OUTREACH_AUTOSEND_MIN_SCORE', 50),
            // Най-рано на колко минути една стъпка, най-много първи писма и напомняния на стъпка (дневният таван и квотите на кутиите важат пак).
            'tick_minutes' => 5,
            'per_tick' => 10,
            'followups_per_tick' => 5,
            // Чернова, по-стара от толкова дни, не се праща сама (находките може да са остарели): остава за човек.
            'max_draft_age_days' => 7,
            // Подписът, когато кутията няма свое име (OUTREACH_MAIL_N_SIGNER). „Creatium“ в него дава „Пишем ви от Creatium Lab“.
            'sender' => 'Creatium Lab',
            // Проверка на текста: думи в наблюдението, дължина на темата, числа, които са позволени освен тези от доклада и находките, цени.
            'words' => ['min' => 60, 'max' => 180],
            'subject_max' => 60,
            'allowed_numbers' => ['14', '100'],
            'allow_prices' => false,
            // Автоматично спиране (и съобщение в Telegram): отписвания над rate от автоматичните писма за window_days (при поне min_sample писма),
            // пауза на кутия днес от охранителя на здравето, отписване с „spam“ или „complaint“, или отказ на SMTP със спам маркер.
            'stop' => [
                'unsubscribe_rate' => 0.02,
                'min_sample' => 30,
                'window_days' => 7,
                'error_pattern' => '/spam|blacklist|blocklist|dnsbl|reputation|abuse|5\.7\.1\b/i',
            ],
            // Дневният преглед в Telegram, час в София.
            'digest_at' => '20:05',
        ],

        // Писма, написани от Claude (Support\Outreach\LetterWriter): само с ANTHROPIC_API_KEY и включена настройка „Писма от Claude“.
        'letters' => [
            'max_per_day' => max(0, (int) env('OUTREACH_CLAUDE_LETTERS_PER_DAY', 150)),
            'max_tokens' => 700,
            'max_facts' => 3,
        ],

        // Автопилотът намира, оценява и подготвя чернови. Никога не праща писма: пращането е само с клик от човек.
        // OUTREACH_AUTOPILOT=true го включва; от „Автопилот“ в админа се променят плановете, лимитите и паузата.
        'autopilot' => [
            'enabled' => (bool) env('OUTREACH_AUTOPILOT', false),
            // Най-много нови бизнеса на ден и най-много търсения на ден (всяко търсене в Google Maps е до 3 кредита в Serper).
            'daily_new' => (int) env('OUTREACH_AUTOPILOT_DAILY_NEW', 30),
            'daily_searches' => (int) env('OUTREACH_AUTOPILOT_DAILY_SEARCHES', 6),
            // „Режим без сайт“ (17.12.2026): автопилотът търси само в България бизнеси без собствен сайт (без сайт или само страница във Facebook,
            // Instagram и подобни) с телефон и ги праща в Обаждания, не в писма. Променя се от „Автопилот“.
            'no_site_mode' => (bool) env('OUTREACH_NO_SITE_MODE', true),
            // Една и съща комбинация пазар, град и вид не се търси пак за толкова дни.
            'repeat_days' => 30,
            // Чернова се подготвя само за бизнеси с поне толкова точки.
            'min_score' => 45,
            // Кои пазари, градове (празно = всички) и видове бизнес се въртят. Променя се от „Автопилот“.
            'plan' => [
                'gb' => ['enabled' => true, 'cities' => [], 'categories' => ['dentist', 'beauty', 'hairdresser', 'physiotherapy', 'veterinary', 'car_repair', 'fitness', 'builder', 'restaurant', 'agency', 'web_agency']],
                'ie' => ['enabled' => true, 'cities' => [], 'categories' => ['dentist', 'beauty', 'hairdresser', 'physiotherapy', 'veterinary', 'car_repair', 'fitness', 'builder', 'restaurant', 'agency', 'web_agency']],
                'nl' => ['enabled' => true, 'cities' => [], 'categories' => ['dentist', 'beauty', 'hairdresser', 'physiotherapy', 'veterinary', 'car_repair', 'fitness', 'builder', 'restaurant', 'agency', 'web_agency']],
                'bg' => ['enabled' => true, 'cities' => [], 'categories' => ['dentist', 'beauty', 'hairdresser', 'physiotherapy', 'veterinary', 'car_repair', 'fitness', 'builder', 'restaurant']],
            ],
        ],
    ],

    // SEO здраве (админ): вътрешно обхождане на нашия сайт, без заявки навън. Автоматично най-много веднъж на interval_hours,
    // от посещенията (след отговора). SEO_HEALTH_AUTO=false го спира (ръчното „Провери сега“ и командата работят).
    'seo_health' => [
        'auto' => (bool) env('SEO_HEALTH_AUTO', true),
        'interval_hours' => max(1, (int) env('SEO_HEALTH_INTERVAL_HOURS', 24)),
        'max_urls' => 200,
        'budget_seconds' => 150,
        'keep_reports' => 30,
    ],

    // „Възможности“ (админ): обществени поръчки (TED, Contracts Finder, Find a Tender), агенции партньори, ръчно добавени
    // възможности. Нищо не се подава и не се праща автоматично. Тендерите са безплатни и без ключ, затова са включени по подразбиране.
    // OPPORTUNITIES_ENABLED=false спира събирането (ръчното добавяне и екраните работят).
    'opportunities' => [
        'enabled' => (bool) env('OPPORTUNITIES_ENABLED', true),
        // Всеки източник се опреснява най-много веднъж на толкова часа (от посещенията на сайта, под ключалка в кеша).
        'interval_hours' => max(1, (int) env('OPPORTUNITIES_INTERVAL_HOURS', 6)),
        // Колко дни назад по дата на публикуване се гледа при всяко опресняване.
        'lookback_days' => max(1, (int) env('OPPORTUNITIES_LOOKBACK_DAYS', 21)),
        'timeout' => 20,
        'user_agent' => 'CreatiumLab-OpportunityFeed/1.0',
        // Най-много страници на източник при едно опресняване (TED до 250 известия на страница, Contracts Finder и Find a Tender до 100).
        'max_pages' => ['ted' => 2, 'contracts-finder' => 4, 'find-a-tender' => 4],
        // Минимална оценка, за да се запази възможност (по-слабите съвпадения на ключови думи се пропускат).
        'min_score' => (int) env('OPPORTUNITIES_MIN_SCORE', 25),
        // Брояч в менюто: нови възможности с поне толкова точки.
        'badge_score' => (int) env('OPPORTUNITIES_BADGE_SCORE', 60),
        // CPV кодовете, по които се търси в TED и се разпознава в Contracts Finder и Find a Tender (код => име на български).
        // 72000000 (всички ИТ услуги) е твърде широк и затова го няма.
        'cpv' => [
            '72413000' => 'Услуги по уеб дизайн',
            '72212224' => 'Разработка на софтуер за редактиране на уеб страници',
            '72420000' => 'Услуги по разработка за интернет',
            '72421000' => 'Разработка на клиентски приложения за интернет или интранет',
            '72415000' => 'Услуги по хостинг и поддръжка на уебсайт',
            '79340000' => 'Рекламни и маркетингови услуги',
            '79341000' => 'Рекламни услуги',
            '79341400' => 'Услуги за рекламни кампании',
            '79342000' => 'Маркетингови услуги',
            '79342100' => 'Услуги по директен маркетинг',
            '79342200' => 'Услуги по промоции',
            '79413000' => 'Консултантски услуги по управление на маркетинга',
            '79416000' => 'Услуги по връзки с обществеността',
            '79822500' => 'Услуги по графичен дизайн',
        ],
        // Колко тежи всеки CPV код за съвпадението (0 до 40 точки): уебсайтове най-много, после маркетинг, после съседните услуги.
        'cpv_weight' => [
            '72413000' => 40, '72212224' => 40, '72420000' => 38, '72421000' => 36, '72415000' => 22,
            '79340000' => 32, '79341000' => 30, '79341400' => 30, '79342000' => 32, '79342100' => 28, '79342200' => 26,
            '79413000' => 22, '79416000' => 24, '79822500' => 26,
        ],
        // Пазари по ISO 3166 (две букви): висок, среден; всичко друго в ЕС е нисък, извън ЕС още по-нисък.
        'markets' => [
            'high' => ['BG', 'GB', 'IE', 'NL'],
            'medium' => ['DE', 'AT', 'CH'],
            'eu' => ['BE', 'LU', 'FR', 'ES', 'IT', 'PT', 'GR', 'CY', 'MT', 'DK', 'SE', 'FI', 'EE', 'LV', 'LT', 'PL', 'CZ', 'SK', 'SI', 'HR', 'HU', 'RO'],
        ],
        // Езици, на които можем да работим (ISO 639-1).
        'languages' => ['en', 'bg', 'de', 'nl'],
        // Реалистична стойност за малка агенция в евро: под low е дребно, между low и high е най-добре, над huge е рамково споразумение.
        'value_band' => ['low' => 2000, 'high' => 150000, 'big' => 500000, 'huge' => 1500000],
        // Курсове към евро за сравнението на стойностите.
        'rates' => ['EUR' => 1.0, 'GBP' => 1.15, 'BGN' => 0.5113, 'PLN' => 0.23, 'SEK' => 0.09, 'DKK' => 0.134, 'CZK' => 0.04, 'HUF' => 0.0025, 'RON' => 0.2, 'CHF' => 1.05, 'NOK' => 0.087],
        // Подготвени търсения в платформи за свободна практика (само връзки, нищо не се събира автоматично). Променят се от екрана.
        'saved_searches' => [
            ['label' => 'Upwork: уеб дизайн', 'url' => 'https://www.upwork.com/nx/search/jobs/?q=web%20design&sort=recency'],
            ['label' => 'Upwork: WordPress и Laravel', 'url' => 'https://www.upwork.com/nx/search/jobs/?q=wordpress%20laravel&sort=recency'],
            ['label' => 'Upwork: SEO', 'url' => 'https://www.upwork.com/nx/search/jobs/?q=seo&sort=recency'],
            ['label' => 'Upwork: имейл маркетинг', 'url' => 'https://www.upwork.com/nx/search/jobs/?q=email%20marketing&sort=recency'],
            ['label' => 'Malt: уеб дизайн', 'url' => 'https://www.malt.com/s?q=web+design'],
            ['label' => 'Malt: SEO', 'url' => 'https://www.malt.com/s?q=seo'],
            ['label' => 'freelancermap: WordPress, Laravel', 'url' => 'https://www.freelancermap.com/projects?query=wordpress+laravel'],
            ['label' => 'freelancermap: SEO', 'url' => 'https://www.freelancermap.com/projects?query=seo'],
            ['label' => 'PeoplePerHour: уеб дизайн', 'url' => 'https://www.peopleperhour.com/freelance-jobs?q=web+design'],
            ['label' => 'PeoplePerHour: имейл маркетинг', 'url' => 'https://www.peopleperhour.com/freelance-jobs?q=email+marketing'],
        ],
        // Програми и грантове: кратък списък с връзки (без автоматично събиране).
        'grant_links' => [
            ['label' => 'ИСУН 2020: проекти и покани (България)', 'url' => 'https://eumis2020.government.bg/'],
            ['label' => 'Структурни фондове на ЕС в България', 'url' => 'https://www.eufunds.bg/'],
            ['label' => 'EU Funding & Tenders Portal', 'url' => 'https://ec.europa.eu/info/funding-tenders/opportunities/portal/screen/home'],
        ],
    ],

    // Безплатна проверка на сайт (/proverka-na-sait). audit_price_note е текстът за цената на подробния одит в имейла
    // с отчета, напр. „Подробният одит струва 90 €.“ Празно = „Цената зависи от големината на сайта…“.
    'site_check' => [
        'audit_price_note' => env('CREATIUM_AUDIT_PRICE_NOTE', ''),
        // Обхождане на сайта (App\Support\SiteCheck\SiteCrawler): най-много страници и общо време в секунди.
        'crawl_limit' => max(1, (int) env('SITE_CHECK_CRAWL_LIMIT', 50)),
        'crawl_seconds' => max(5, (int) env('SITE_CHECK_CRAWL_SECONDS', 60)),
        // SSL срок и SPF/DMARC на домейна (публични данни, App\Support\SiteCheck\SecurityProbe). Изключено в тестовете.
        'security_probe' => (bool) env('SITE_CHECK_SECURITY', true),

        // Платените стъпки след безплатната проверка (26.11.2026). Само числата са тук, текстовете са в site_check_offers (BG и EN).
        // fix: „Оправяме трите най-важни проблема“, еднократна цена в евро, срок в дни и колко дни след това цената се приспада от пакет.
        // monitor: следене на сайта, евро на месец (клиентът става абонат с monthly_fee и отметка „Месечна проверка на сайта“).
        'offers' => [
            'fix' => ['price' => max(1, (int) env('CREATIUM_FIX_PRICE', 190)), 'days' => 7, 'credit_days' => 30],
            'monitor' => ['price' => max(1, (int) env('CREATIUM_MONITOR_PRICE', 29))],
        ],

        // Три кратки писма след отчета (ден 2, 5 и 14 от отчета), само за хората, дали съгласие във формата след 26.11.2026.
        // Без cron: SendSiteCheckFollowUps (след отговора, най-много веднъж на 10 минути, от 09:00 до 19:00 по София).
        'followups' => [
            'enabled' => (bool) env('SITE_CHECK_FOLLOWUPS', env('APP_ENV') === 'production'),
            'days' => [2, 5, 14],
            'per_tick' => 10,
            'max_failures' => 3,
            // Най-малко толкова дни между две писма и най-късно колко дни след отчета още пишем.
            'min_gap_days' => 1,
            'max_age_days' => 30,
        ],

        // Месечна проверка за абонатите с отметка „Месечна проверка на сайта“: най-много един сайт на тик, на 30 дни.
        'monthly' => [
            'enabled' => (bool) env('SITE_CHECK_MONTHLY', env('APP_ENV') === 'production'),
            'every_days' => 30,
        ],
    ],

    // Второ напомняне за запитване, което никой не е отворил (ADMIN-PLAN 2.5). Без cron: RemindUnansweredLeads (след отговора, най-много веднъж на 10 минути)
    // и creatium:lead-reminders. Само в работно време по София, само за запитвания не по-стари от max_age_hours.
    'lead_reminders' => [
        'enabled' => (bool) env('LEAD_REMINDERS', env('APP_ENV') === 'production'),
        'after_minutes' => 30,
        'max_age_hours' => 72,
        'from_hour' => 9,
        'to_hour' => 19,
        'days' => [1, 2, 3, 4, 5],
        'per_tick' => 5,
    ],

    // Текстовете на платените стъпки след проверката (имейлите, страницата /proverka-na-sait и поръчката). :price, :days и :credit_days се попълват
    // от site_check.offers (App\Support\SiteCheck\Offers). Без тире и двоеточие, без обещани резултати.
    'site_check_offers' => [
        'fix' => [
            'name' => 'Оправяме трите най-важни проблема',
            'lead' => 'Вземаме трите най-важни проблема от вашия отчет и ги оправяме вместо вас.',
            'price_line' => ':price, еднократно',
            'days_line' => 'Готово до :days дни.',
            'credit' => 'Ако започнете някой от пакетите ни в рамките на :credit_days дни, :price се приспадат от цената му.',
            'button' => 'Поръчайте оправянето',
            'note' => 'Бутонът не е плащане. Само потвърждавате, че искате да ви пишем, и ви пращаме оферта.',
            'next_action' => 'Свържете се за оферта „трите проблема“',
        ],
        'monitor' => [
            'name' => 'Следене на сайта',
            'lead' => 'Следим сайта ви и всеки месец ви пращаме нов отчет.',
            'price_line' => ':price на месец',
            'items' => [
                'На всеки 6 часа проверяваме дали сайтът ви работи.',
                'Следим кога изтичат SSL сертификатът и домейнът.',
                'Всеки месец пускаме пълната проверка отново и ви пращаме кратък отчет.',
            ],
            'button' => 'Поръчайте следенето',
            'note' => 'Бутонът не е плащане. Само потвърждавате, че искате да ви пишем, и ви пращаме оферта.',
            'next_action' => 'Свържете се за оферта „следене на сайта“',
        ],
        // Секцията „След проверката“ на /proverka-na-sait (без бутони за поръчка, защото поръчката иска отчет).
        'after' => [
            'title' => 'След проверката',
            'text' => 'Проверката си остава безплатна. Ако искате помощ, има две стъпки, които можете да поръчате по желание. Поръчват се от линка в имейла с отчета ви, затова тук няма бутон.',
            'fix_text' => 'Оправяме трите най-важни проблема от вашия отчет. Готово до :days дни. Ако започнете някой от пакетите ни в рамките на :credit_days дни, :price се приспадат от цената му.',
            'monitor_text' => 'Всеки месец пускаме пълната проверка отново и ви пращаме кратък отчет. На всеки 6 часа проверяваме дали сайтът ви работи и кога изтичат SSL сертификатът и домейнът.',
        ],
    ],

    // Страницата /proverka-na-sait в дизайн Г (поръчка от собствениците, 18.11.2026). Проверката е и автоматична (отчет на имейла до няколко
    // минути), и ръчна (личен преглед от специалист до два работни дни). Целите са ключове; етикетите им са тук (админът ги чете от тази част).
    'site_check_page' => [
        // SEO фаза 1 (21.12.2026): страницата се подрежда около търсените фрази. Всичко по-долу описва само това, което проверката наистина прави.
        'seo_title' => 'Безплатна SEO проверка на сайт онлайн',
        'checks_title' => 'Какво проверяваме в сайта ви',
        'checks_intro' => 'Проверяваме началната страница и обхождаме до :pages страници от сайта. Всичко се чете от публичните страници, нищо не се въвежда и не се променя в сайта ви.',
        'checks' => [
            ['Технически SEO одит и проверка на сайт за грешки', 'Защитена връзка (HTTPS), пренасочване от http към https, забрани за търсачките в кода и в robots.txt, карта на сайта, canonical адреси, дублирани адреси, повредени връзки, грешки на сървъра, смесено съдържание, езикови версии (hreflang), защитни заглавия, срок на SSL сертификата и имейл записи SPF и DMARC.'],
            ['Проверка на скорост на сайт', 'Колко бързо сървърът отговаря на началната страница и колко тежки са снимките. Когато проверката на Google PageSpeed е налична, добавяме и скоростта на телефон.'],
            ['Съдържание и заглавия', 'Заглавие и описание за Google, едно главно заглавие (H1), подредба на заглавията, снимки без описание (alt), повтарящи се заглавия и повтарящ се текст.'],
            ['Видимост в AI търсачки', 'Дали ChatGPT, Perplexity и Claude могат да четат сайта според robots.txt и дали има структурирани данни за бизнеса (schema). Не проверяваме дали асистентите ви препоръчват в момента.'],
            ['Местно присъствие и проследяване', 'Телефон за обаждане с едно докосване, адрес, връзка към политика за поверителност и как изглежда линкът при споделяне. За проследяване отбелязваме само имената на инструментите, които изглеждат инсталирани, никога идентификатори.'],
        ],
        'report_note' => 'Илюстрация на структурата на отчета, без данни от реален сайт. Вашият отчет показва вашите резултати.',
        'score_title' => 'Какво означава оценката',
        'score_text' => [
            'Оценката е от 0 до 100. Започва от резултата на началната страница и се намалява за проблемите, които намерим в обхванатите страници. Грешките тежат най-много, предупрежденията по-малко, а съветите почти не променят оценката.',
            'Тя показва колко добре е подредена техническата основа на сайта, не колко посетители имате и на кое място сте в Google. Висока оценка не гарантира позиции, а ниска означава, че има какво да се оправи първо.',
        ],
        'limits_title' => 'Какво не прави проверката',
        'limits' => [
            'Не измерва позиции в Google, посещаемост, продажби или реклами.',
            'Не влиза в администрацията на сайта и не изпробва пароли или скрити адреси.',
            'Не обещава резултат. Показва какво личи отвън и какво да оправите първо.',
            'Автоматичният доклад може да пропусне неща, които се виждат само с човешки преглед. Затова го преглежда и специалист.',
        ],
        'data_title' => 'Какво става с адреса и имейла ви',
        'data_text' => 'Адресът на сайта и имейлът ви се записват като запитване, за да изпратим отчета и да ви пишем за него. Може да получите до три кратки писма с пояснения, всяко с връзка за отписване с един клик. Повече има в политиката за поверителност.',
        'study_text' => 'Вижте какво намираме най-често в проверените сайтове.',
        'title' => 'Безплатна SEO проверка на сайт и технически одит',
        'text' => 'Въведете адреса на сайта си и получавате на имейла отчет с оценка от 0 до 100, най-важните грешки и какво да оправите първо. Автоматичният доклад идва до няколко минути, а специалист от екипа го преглежда лично до два работни дни.',
        'meta_description' => 'Безплатен SEO анализ на сайт, проверка за грешки и скорост. Технически SEO одит с оценка и отчет на имейла ви до няколко минути.',
        'domain_label' => 'Адрес на вашия уебсайт',
        'email_label' => 'Служебен имейл',
        'goal_label' => 'Коя е основната ви цел в момента',
        'goals' => [
            'leads' => 'Повече запитвания',
            'google' => 'По-добро класиране в Google',
            'speed' => 'По-бърз и модерен сайт',
        ],
        'button' => 'Проверете сайта ми',
        'promise' => 'До няколко минути получавате автоматичния отчет на имейла си. До два работни дни специалист от екипа ни го преглежда лично и ви пише.',
        'thanks_title' => 'Проверката започна',
        'thanks_text' => 'Автоматичният доклад за :domain ще дойде на :email до няколко минути. Личният преглед от специалист в нашия екип ще получите до два работни дни. Ако не виждате писмото, проверете папка „Спам“ или „Промоции“.',
        // Визуализация 1: мокап на одитния доклад (четири секции с препоръка). Без числа и оценки.
        'report_visual' => [
            'label' => 'Преглед на одитния доклад',
            'doc_title' => 'Одитен доклад',
            'doc_site' => 'vashiyatsait.bg',
            'recommendation' => 'Препоръка',
            'sections' => [
                ['title' => 'Скорост на зареждане', 'tip' => 'Смалете тежките снимки на началната страница'],
                ['title' => 'Мобилна използваемост', 'tip' => 'Направете бутона за контакт по-голям'],
                ['title' => 'Техническо SEO', 'tip' => 'Добавете заглавие и описание за Google'],
                ['title' => 'Видимост в AI търсачките', 'tip' => 'Опишете услугите си ясно за ChatGPT'],
            ],
        ],
        'different_label' => 'Какво получавате',
        'different_title' => 'Защо този преглед е различен от автоматичните онлайн инструменти',
        'different' => [
            ['title' => 'Поглед през очите на вашия реален клиент', 'text' => 'Проверяваме как работи сайтът ви на мобилен телефон, колко бързо става ясно с какво се занимавате и колко лесно е да се стигне до контакт.'],
            ['title' => 'Диагностика на техническите спирачки', 'text' => 'Откриваме скритите проблеми със скоростта, индексирането и структурата, които пречат на Google да ви класира пред конкурентите.'],
            ['title' => 'Тест за видимост в новите AI търсачки', 'text' => 'Проверяваме дали ChatGPT, Gemini и Perplexity разпознават вашия бранд и услуги.'],
            ['title' => 'Конкретен план с приоритети', 'text' => 'Получавате подреден списък с най-важните стъпки, които ще донесат най-бърз ефект за бизнеса ви.'],
        ],
        // Визуализация 2: четирите точки на проверката.
        'points_visual' => [
            'label' => 'Четирите точки на проверката',
            'points' => [
                ['title' => 'Мобилно преживяване', 'sub' => 'тест на палеца'],
                ['title' => 'Скорост и код', 'sub' => 'Core Web Vitals'],
                ['title' => 'Търсачки', 'sub' => 'Google и Bing индексация'],
                ['title' => 'AI цитиране', 'sub' => 'ChatGPT и Gemini проверка'],
            ],
        ],
        'faq_title' => 'Често задавани въпроси',
        'faq' => [
            ['q' => 'Защо правите този анализ безплатно?', 'a' => 'Вярваме, че най-добрият начин да започнем разговор е като ви дадем реална стойност още преди да сме работили заедно. Когато видите задълбочения ни подход, сами ще прецените дали искате да ви помогнем с изпълнението.'],
            ['q' => 'Колко време отнема изготвянето на анализа?', 'a' => 'Автоматичният доклад получавате на имейла си до няколко минути, а резултатите от проверката, изготвени лично от специалист в нашия екип, получавате до два работни дни след изпращане на заявката.'],
            ['q' => 'Какво е SEO проверка на сайт?', 'a' => 'Това е преглед на сайта, който показва дали търсачките могат да го намерят, прочетат и покажат. Проверяваме техническата основа, заглавията, скоростта на отговор и достъпа за AI асистенти и ви казваме какво да оправите първо.'],
            ['q' => 'Какво включва техническият SEO одит?', 'a' => 'Включва защитената връзка, забраните за търсачките, картата на сайта, дублираните и повредените адреси, грешките на сървъра, езиковите версии, защитните заглавия и срока на сертификата. Пълният списък е в раздела „Какво проверяваме в сайта ви“.'],
            ['q' => 'Какво означава оценката от 0 до 100?', 'a' => 'Тя показва колко добре е подредена техническата основа на сайта. Не показва посещаемост или позиции в Google и не е обещание за резултат. Подробности има в раздела „Какво означава оценката“.'],
            ['q' => 'Какво става с адреса на сайта и имейла ми?', 'a' => 'Записват се като запитване, за да получите отчета. Може да получите до три кратки писма за него, всяко с връзка за отписване с един клик. Не ги продаваме и не ги предоставяме на трети лица за маркетинг.'],
        ],
    ],

    // Автор на статия, когато я е записал общият акаунт („Админ“) или никой: по категорията (български slug => малко име от екипа).
    // Статия от личния акаунт на член на екипа остава на него. Решение на собствениците, 24.11.2026.
    'blog_authors' => [
        'google-i-ai-tarsene' => 'Владимир',
        'platena-reklama' => 'Владимир',
        'sajtove' => 'Борислав',
        'poddrazhka-i-sigurnost' => 'Борислав',
        'imeyl-kampanii' => 'Мария',
        'onlayn-targoviya' => 'Мария',
    ],

    // IndexNow (Bing, Yandex, Seznam, Naver): новите статии и страници се подават веднага, а Bing захранва ChatGPT търсенето и Copilot.
    // Ключът е публичен по замисъл (файл /{ключ}.txt), затова има фиксирана стойност по подразбиране. Включено само в production.
    'indexnow' => [
        'key' => env('INDEXNOW_KEY', 'b216fc604b83f8af95298b89af885c02'),
        'enabled' => (bool) env('INDEXNOW_ENABLED', env('APP_ENV') === 'production'),
        'endpoint' => 'https://api.indexnow.org/indexnow',
    ],

    // Публичен блог (/blog, линк в менюто, sitemap). BLOG_ENABLED=false го скрива (404); админът работи и така.
    'blog_enabled' => (bool) env('BLOG_ENABLED', true),

    // Дизайнът на публичния сайт: g (концепция Г, главният от 19.11.2026) или current (старият). CREATIUM_DESIGN=current в .env връща стария.
    'design' => env('CREATIUM_DESIGN', 'g'),

    // Вграден CSS в HTML-а (по-бързо първо зареждане). По подразбиране само в production.
    'inline_css' => (bool) env('INLINE_CSS', env('APP_ENV') === 'production'),

    // Къде пристигат известията за нови запитвания от сайта.
    'notify_email' => env('CREATIUM_NOTIFY_EMAIL', env('CREATIUM_EMAIL', 'info@creatiumlab.com')),

    // Данни на администратора на лични данни (показват се в Политиката за поверителност).
    // ЕИК и адрес се показват само ако са зададени (CREATIUM_EIK, CREATIUM_ADDRESS в .env); празно = не се показват.
    'legal' => [
        'company' => env('CREATIUM_COMPANY', 'Creatium Lab'),
        'eik' => env('CREATIUM_EIK') ?: null,
        'address' => env('CREATIUM_ADDRESS') ?: null,
    ],

    // Хората зад Creatium Lab. Името е по желание: ако е празно, показва се само ролята.
    'team' => [
        [
            'name' => 'Борислав Костадинов',
            'role' => 'Full-Stack Developer',
            'description' => 'Правя сайта ви така, че да се зарежда бързо, да работи на телефон и формите наистина да стигат до вас.',
            'bio' => [
                'Моята част е сайтът и всичко, което не се вижда, но трябва да работи. Проверявам всяка страница на телефон, защото там ще ви отворят много от клиентите ви. Следя сайтът да е бърз и защитен, а всяко запитване от формата да стига до вас, а не да се губи по пътя. Настройвам и проследяването, за да знаем какво носи сайтът.',
                'Програмирането не спира с работата. Уча софтуерно инженерство във Великотърновския университет. Пред вас обаче говоря без технически думи. Казвам ви какво сме направили и защо е важно за бизнеса ви.',
            ],
            'skills' => ['Сайт, който се зарежда бързо', 'Удобен на телефон', 'Защитен сайт', 'Запитванията стигат до вас'],
            'g_role' => 'Full-Stack Developer и системна архитектура',
            'g_description' => 'Превръщам бизнес целите и идеите ви в бърза, сигурна и надеждна уеб среда.',
            'g_bio' => [
                'Моята задача е сайтът и вътрешните ви системи да работят без забавяне и без технически компромиси. Проектирам цялостната структура така, че всяка страница да се зарежда мигновено на телефон и да води посетителя естествено към изпращане на запитване.',
                'Отговарям за техническата основа, която остава скрита за потребителя, но определя успеха на онлайн присъствието. Свързвам сайта с външни бизнес платформи и настройвам точното отчитане на данните, за да имате ясна представа за всяко действие и за реалния принос на дигиталните канали.',
            ],
            'g_skills' => [
                'Системна архитектура и уеб разработка',
                'Скорост и мобилна оптимизация',
                'Отчитане на данни и системни връзки',
                'Техническа сигурност и поддръжка',
            ],
            'image' => 'images/team/borislav-kostadinov.webp',
            'linkedin' => 'https://www.linkedin.com/in/borislav-kostadinov-7ba990285/',
        ],
        [
            'name' => 'Владимир Цончев',
            'role' => 'Маркетинг и SEO',
            'description' => 'Грижа се хората да ви намират в Google и да ви пишат. И проверявам дали наистина ви звънят.',
            'bio' => [
                'Работата ми започва с въпроса как ви търсят клиентите. Подреждам профила ви в Google, пиша текстовете, пускам рекламите в Google и Meta и изпращам имейлите. Гледам и дали ви откриват асистенти като ChatGPT. Накрая проверявам най-важното, а именно дали идват обаждания и запитвания.',
                'Учих мениджмънт, после дигитален маркетинг в SoftUni, и продължавам да уча, защото тук нещо се променя всеки месец. Спокоен съм и не се отказвам лесно. Ако нещо не носи резултат, търся причината и го променяме.',
            ],
            'skills' => ['Да ви намират в Google', 'Профил в Google', 'Реклами в Google и Meta', 'Имейли до клиентите ви'],
            'g_role' => 'Head of Growth и дигитален маркетинг',
            'g_description' => 'Привличам точните клиенти от Google, Meta и AI търсачките и превръщам интереса им в реални продажби.',
            'g_bio' => [
                'Работата ми започва със задълбочен анализ на пазара и навиците на вашите клиенти. Подреждам присъствието ви в Google Maps и подготвям съдържанието ви така, че AI асистенти като ChatGPT и Gemini да препоръчват именно вашия бизнес при търсене.',
                'Управлявам рекламните бюджети в Google и Meta с фокус върху реалната възвръщаемост, а не върху празни показвания. Следя данните в реално време, проверявам нови пазарни подходи и настройвам кампаниите прецизно, за да постигнем предвидим и устойчив растеж.',
            ],
            'g_skills' => [
                'Google Ads и Meta Ads стратегии',
                'GEO и видимост в AI търсачки',
                'Локално SEO и Google Бизнес профил',
                'Оптимизация на продажби и рекламни бюджети',
            ],
            'image' => 'images/team/vladimir-tsonchev-2026.webp',
            'linkedin' => 'https://www.linkedin.com/in/vladimirtsonchev/',
        ],
        [
            'name' => 'Мария Флорова',
            'role' => 'Брандиране, имейл кампании и социални мрежи',
            'description' => 'Вярвам, че добрият маркетинг е повече от комуникация. Той създава бранд изживяване и превръща интереса в реален растеж.',
            'bio' => [
                'Завърших „Медии и комуникации“ в Англия, където освен знанията натрупах и практически опит в международна среда. Там развих стратегическо мислене, креативен подход и по-широк поглед към съвременния маркетинг.',
                'Работя с имейл маркетинг, брандинг, CRM, B2B маркетинг, платена реклама, съдържание и видео. Съчетавам креативност, стратегия и анализ на данни, за да правя кампании с измерими резултати. За мен силният бранд се гради с последователност, автентичност и истинска връзка с хората.',
            ],
            'skills' => ['Брандинг', 'Имейл маркетинг и CRM', 'Платена реклама', 'Съдържание и видео'],
            'g_role' => 'Бранд стратегия, съдържание и имейл маркетинг',
            'g_description' => 'Изграждам разпознаваемия облик и гласа на бранда, които превръщат първия контакт в дългосрочно доверие.',
            'g_bio' => [
                'Моята задача е да представя бизнеса ви така, че още при първата среща клиентът да разбере защо да избере именно вас. Създавам цялостната комуникация, съдържанието за социалните мрежи и рекламните визии, които правят присъствието ви убедително и запомнящо се.',
                'С практически опит в международна среда изграждам и автоматизираните имейл поредици след първоначалното запитване. Съчетавам творческия поглед с наблюденията върху поведението на потребителите, за да превърнем първоначалния интерес в редовни клиенти и постоянни продажби.',
            ],
            'g_skills' => [
                'Бранд позициониране и идентичност',
                'Имейл маркетинг и автоматизации',
                'Съдържание, текстове и видео',
                'Бизнес комуникация и социални мрежи',
            ],
            'image' => 'images/team/maria-florova.webp',
            'linkedin' => 'https://www.linkedin.com/in/maria-florova/',
        ],
    ],

    // Често задавани въпроси (страница „За нас“, под картите на екипа).
    // Страница „Често задавани въпроси“ (/vaprosi). „group“ подрежда въпросите в теми; празно = без тема.
    'questions' => [
        ['q' => 'Как се определя цената на проекта?', 'a' => 'Цената е фиксирана и я знаете, преди да започнем. Core Изграждане е [[plan:0:from]] [[plan:0:monthly]] на месец, Pro Ускорение е [[plan:1:from]] [[plan:1:monthly]] на месец, а Enterprise Партньорство е [[plan:2:from]] [[plan:2:monthly]] на месец, по индивидуална оферта. При годишно плащане получавате [[free_months]] месеца безплатно, тоест [[plan:0:from]] [[plan:0:yearly]], [[plan:1:from]] [[plan:1:yearly]] и [[plan:2:from]] [[plan:2:yearly]] на година. Какво точно получавате и в какъв срок, пишем в офертата.', 'group' => 'Цени и плащане'],
        ['q' => 'Каква е ролята на месечния абонамент?', 'a' => 'За да носи реални резултати, един сайт се нуждае от постоянна грижа и развитие, а не просто да стои като визитка. Месечният абонамент покрива денонощната техническа сигурност, хостинга, редовните архиви и обновления, както и маркетинговите дейности. Това са следене на посещенията в Google Analytics, грижа за профила ви в Google Maps и за това да ви разбират AI асистентите (ChatGPT, Gemini), имейл комуникацията и текущите промени по сайта.', 'group' => 'Цени и плащане'],
        ['q' => 'Как протича процесът на плащане?', 'a' => 'Плащането е месечно, по абонамент. Core Изграждане е [[plan:0:from]] [[plan:0:monthly]] на месец, Pro Ускорение [[plan:1:from]] [[plan:1:monthly]] на месец, а Enterprise Партньорство [[plan:2:from]] [[plan:2:monthly]] на месец според индивидуалната оферта. Можете да платите и годишно, като за 12 месеца плащате 10.', 'group' => 'Цени и плащане'],
        ['q' => 'За колко време е фиксирана месечната цена?', 'a' => 'Абонаментната цена е фиксирана за първите 6 месеца. След това може да се промени, като ви уведомяваме предварително. При годишно плащане цената важи за цялата платена година.', 'group' => 'Цени и плащане'],
        ['q' => 'Рекламният бюджет включен ли е в цената?', 'a' => 'Не. Бюджетът за реклама във Facebook и Instagram се плаща от вас директно на Meta. Ние следим рекламите и ви казваме какво носят.', 'group' => 'Цени и плащане'],
        ['q' => 'Има ли гаранция?', 'a' => 'Да. Ако 60 дни след пускането на сайта нямате трафик, връщаме парите, които сте платили. Посещенията се измерват с Google Analytics, който настройваме при старта.', 'group' => 'Цени и плащане'],
        ['q' => 'Включени ли са хостингът и домейнът?', 'a' => 'Да. В месечния абонамент настройваме и поддържаме хостинга, домейна и служебните имейл адреси. Ако вече имате домейн, го свързваме с новия сайт.', 'group' => 'Цени и плащане'],
        ['q' => 'За какво време се изпълнява един проект?', 'a' => 'Стандартният срок за изграждане на платформата, внедряване на аналитичните системи и подготовка на първоначалните маркетингови процеси е между 1 и 2 седмици. Уточняваме срока в началото и го спазваме.', 'group' => 'Изработка и срокове'],
        ['q' => 'Необходимо ли е да разполагаме с готови текстове и визии?', 'a' => 'Не е задължително. В рамките на маркетинговото обслужване ние поемаме структурирането и написването на професионални, продаващи текстове и статии, съобразени с бизнеса ви. За визуалната част работим с вашите реални кадри или подбираме подходящи лицензирани изображения.', 'group' => 'Изработка и срокове'],
        ['q' => 'Ще видя ли сайта, преди да бъде пуснат?', 'a' => 'Да. Преди официалното пускане получавате демо версия, която разглеждате на компютър и телефон. Нанасяме корекциите и пускаме сайта едва след вашето одобрение.', 'group' => 'Изработка и срокове'],
        ['q' => 'Можете ли да обновите сегашния ни сайт, вместо да правите нов?', 'a' => 'Да. Започваме с преглед на сегашния сайт и ви казваме какво има смисъл да се запази и какво да се преработи. Понякога обновяването е по-бързият и по-евтиният път.', 'group' => 'Изработка и срокове'],
        ['q' => 'Правите ли онлайн магазини?', 'a' => 'Да. Изграждаме онлайн магазини с плащане с карта (Stripe, myPOS, Apple Pay, Google Pay), проследяване на поръчките и автоматични имейли след покупка.', 'group' => 'Изработка и срокове'],
        ['q' => 'Работите ли с бизнеси извън София?', 'a' => 'Да. Работим с бизнеси от цяла България. Разговорите и прегледите са онлайн, така че мястото няма значение.', 'group' => 'Изработка и срокове'],
        ['q' => 'Защо разработката на сайта и маркетингът се изпълняват заедно?', 'a' => 'Когато уеб сайтът и маркетингът се възлагат на различни изпълнители, комуникацията често се забавя и се получават разминавания. Маркетинговата стратегия се сблъсква с технически ограничения на платформата, а сайтът липсва проследяващи кодове и правилна структура. Когато се проектират интегрирано, уеб сайтът се изгражда с вече внедрена аналитика, подготвени имейл фунии и SEO архитектура от самото начало.', 'group' => 'Google, реклама и AI'],
        ['q' => 'Гарантирате ли първо място в Google?', 'a' => 'Никой честен специалист не гарантира позиция. Гарантираме работата и прозрачен месечен отчет какво се е променило.', 'group' => 'Google, реклама и AI'],
        ['q' => 'Какво е видимост в AI асистентите?', 'a' => 'Все повече хора питат ChatGPT или Gemini за препоръка. AI асистентите препоръчват бизнеси, които описват ясно какво правят и къде. Подреждаме сайта и профилите ви така, че да ги разбират.', 'group' => 'Google, реклама и AI'],
        ['q' => 'Имаме ли възможност да правим самостоятелни промени по съдържанието?', 'a' => 'Да. Сайтовете се изграждат с удобен и лесен за управление административен панел. В допълнение, вашият абонамент включва и нашата регулярна поддръжка. Така при нужда от промяна в цени, оферти или текстове можем да я извършим бързо вместо вас.', 'group' => 'След пускането'],
        ['q' => 'Какво става, ако сайтът спре да работи?', 'a' => 'Следим сайта денонощно. Ако спре, получаваме сигнал и реагираме веднага, а ежедневните резервни копия ни позволяват да го върнем бързо.', 'group' => 'След пускането'],
        ['q' => 'Ще знам ли колко запитвания идват от сайта?', 'a' => 'Да. Настройваме проследяване на всяко запитване и обаждане, така че виждате колко клиенти идват от сайта и от кой канал.', 'group' => 'След пускането'],
        ['q' => 'Колко бързо отговаряте?', 'a' => 'На всяко запитване отговаряме най-късно до един работен ден.', 'group' => 'След пускането'],
    ],

    // Страница „За нас“.
    'about' => [
        'subtitle' => '',
        'paragraphs' => [],
        // Нов дизайн Г: страницата „За нас“ говори като агенция (кои сме, метод, стандарти, основатели). Празно = секцията не се показва.
        'g_intro_title' => 'Дигитална агенция за бизнеси',
        'g_intro' => [
            'Създадохме Creatium Lab с мисията да подпомагаме компании в България и чужбина да изградят дигитално присъствие по съвременни стандарти, а не по остарели шаблони. Израснахме с технологиите и виждаме колко бързо се променя начинът, по който хората търсят и купуват. Затова свързваме бранда, модерния и бърз сайт, видимостта в Google и AI търсачките, рекламите и автоматизациите в един работещ механизъм.',
            'Съчетаваме скоростта и глада за резултати на новото поколение с високи стандарти на работа. Получавате ясен план, редовни отчети и директна комуникация с нас на всеки етап от развитието на бизнеса ви.',
        ],
        'g_method_title' => 'Как работим',
        'g_method' => [
            ['title' => 'Разговор и преглед', 'text' => 'Изслушваме целите ви и преглеждаме сегашния ви сайт, профил в Google и реклами. Получавате ясна оферта с фиксирана цена.'],
            ['title' => 'Бранд и сайт', 'text' => 'Изграждаме или обновяваме сайта така, че да е бърз, удобен на телефон и насочен към запитвания. Преди пускането го разглеждате като демо.'],
            ['title' => 'Видимост и реклами', 'text' => 'Настройваме профила в Google, SEO, рекламите и проследяването, за да виждате откъде идва всяко запитване.'],
            ['title' => 'Грижа и растеж', 'text' => 'Поддържаме сайта, следим го денонощно и всеки месец изпращаме отчет със следващите стъпки.'],
        ],
        'g_standards_title' => 'Защо го правим по този начин',
        'g_standards' => [
            ['title' => 'Не губим време в излишни приказки', 'text' => 'Докато другите агенции правят безкрайни презентации и бавят процесите със седмици, ние предпочитаме да действаме. Изграждаме, тестваме в реална среда, гледаме числата и подобряваме това, което работи.'],
            ['title' => 'Играем по новите правила на интернет', 'text' => 'Начинът, по който хората търсят и избират фирми днес, няма нищо общо с този отпреди пет години. Вместо да разчитаме на остарели похвати, използваме най-новите технологии, скоростта на съвременния уеб и присъствието в AI асистенти като ChatGPT и Gemini, за да ви поставим пред конкурентите ви.'],
            ['title' => 'Гледаме на вашия бизнес като на свой собствен', 'text' => 'За нас успехът не се измерва с празни кликове, а с реални клиенти и ръст на продажбите. Винаги даваме честна преценка и насочваме енергията и бюджета ви само към ходовете, които имат смисъл.'],
            ['title' => 'Всичко, което изградим, остава за вас', 'text' => 'Не вярваме в изкуственото обвързване и скритите вратички. Всички акаунти, данни, системи и ресурси, които създадем заедно, са изцяло ваша собственост от първия ден.'],
        ],
        'g_founders_title' => 'Екипът',
        // Колко сме: броят (като дума) и имената идват от екипа по-долу ({count}, {names}). Празно = не се показва.
        'g_team_line' => 'Creatium Lab е екип от {count} души в София, {names}.',
        // „Защо го правим“: историята на екипа (страница „За нас“, над екипа). Празен списък скрива секцията.
        'story_title' => 'Защо го правим',
        'story' => [
            'Сайтът е готов, рекламата върви, а телефонът мълчи.',
            'Виждахме го отново и отново. Бизнесът плаща на един човек за сайт и на друг за реклама. Всеки си върши своята част, но никой не отговаря на простия въпрос дали идват клиенти.',
            'Затова работим като един екип. Борислав прави сайта и техническата част, Владимир се грижи хората да ви намират и да ви пишат. Отговаряме за целия път, от първото посещение до първото запитване, и след това.',
            'Цената е записана в офертата, а отговор получавате до един работен ден. Ние сме с вас по пътя на реализирането.',
        ],
    ],

    // Начална страница: всяка секция е отделен блок, редактира се от админ панела („Текстове по страниците“).
    'home_hero' => [
        // SEO фаза 1 (21.12.2026): заглавието казва какво правим и за кого. Старите текстове са в App\Support\HomeHero2026.
        'title' => 'Изработваме сайтове, които помагат на бизнеса ви да печели клиенти.',
        'highlight' => 'Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви.',
        // Нов дизайн Г, пети кръг (13.11.2026): подзаглавие на g началната страница (старият дизайн чете само highlight).
        'g_highlight' => 'Създаваме бързи уебсайтове, оптимизираме присъствието ви в Google и проследяваме откъде идват запитванията ви.',
        'button' => 'Получете оферта',
        // Думи от заглавието, които се оцветяват (по една на ред в админа).
        'accent' => ['клиенти'],
    ],

    // Текстът на собствениците (октомври 2026). Празен ред в текста на карта = нов абзац.
    'home_problem' => [
        // „01 / Решението“ (собствениците, ноември 2026): решението вместо проблема, статистика и двете части на системата.
        'eyebrow' => 'Решението',
        'solution_title' => 'Цялостен подход към дигиталното ви присъствие',
        'solution_text' => 'Клиентът възприема бранда ви като едно цяло, от първата среща в мрежата до финалната сделка. Затова развиваме дигиталната ви стратегия интегрирано и свързваме дизайна, технологията и маркетинга в единен механизъм.',
        'guide_label' => 'Принципите, по които ви напътстваме',
        'guide_items' => [
            [
                'icon' => 'magnifying-glass',
                'title' => 'Стратегическа видимост',
                'text' => 'Позиционираме бранда ви с прецизност пред аудитория с ясен интерес и намерение за покупка.',
            ],
            [
                'icon' => 'shield-halved',
                'title' => 'Репутация и доверие',
                'text' => 'Оформяме визуалните и текстовите послания така, че да изграждат авторитет още при първия контакт.',
            ],
            [
                'icon' => 'gauge-high',
                'title' => 'Технологичен стандарт',
                'text' => 'Разработваме бързи и интуитивни платформи, проектирани за безупречно потребителско изживяване.',
            ],
            [
                'icon' => 'heart-pulse',
                'title' => 'Устойчивост във времето',
                'text' => 'Изграждаме процеси за комуникация, които превръщат първоначалния интерес в дългосрочни взаимоотношения.',
            ],
        ],
        // Числата за бизнеса и печалбата (собствениците, ноември 2026): „за вас“ (meaning) казва какво значи числото за бизнеса.
        'stats' => [
            ['icon' => 'location-dot', 'value' => '28%', 'text' => 'от търсенията на бизнес наблизо от телефона завършват с покупка', 'meaning' => 'Хората, които ви търсят, са готови да купят. Важното е да ви намерят точно тогава.', 'source' => 'Google', 'url' => 'https://www.thinkwithgoogle.com/data/local-search-conversion-statistics/'],
            ['icon' => 'store', 'value' => '+70%', 'text' => 'по-склонни са клиентите да ви посетят при пълен профил в Google, а 50% да купят', 'meaning' => 'Снимки, отзиви и точно работно време създават доверие още преди първия разговор.', 'source' => 'Google', 'url' => 'https://support.google.com/business/answer/10515606'],
            ['icon' => 'gauge-high', 'value' => '+8,4%', 'text' => 'повече покупки в онлайн търговията при 0,1 секунди по-бързо зареждане на телефон', 'meaning' => 'Бързината е част от доверието. Клиентът не чака, не се съмнява и стига до вас.', 'source' => 'Deloitte, 2020', 'url' => 'https://www.deloitte.com/ie/en/services/consulting/research/milliseconds-make-millions.html'],
            ['icon' => 'envelope-open-text', 'value' => '38 €', 'text' => 'връща средно всяко 1 €, вложено в поддържане на връзка с клиентите по имейл', 'meaning' => 'Който вече ви познава, купува отново, ако му напомните навреме.', 'source' => 'Litmus', 'url' => 'https://www.litmus.com/press/litmus-research-finds-email-marketing-roi-is-38-to-1'],
        ],
        // Една карта: всичко, което клиентът среща, е изградено като едно (собствениците: без разделение).
        'system_title' => 'Всичко, което клиентът вижда за вас, е изградено като едно.',
        'system_text' => 'Обединяваме бранд идентичността, дигиталната платформа и маркетинговите канали в печеливша екосистема. Свързваме позиционирането с конверсиите, за да гарантираме силен пазарен отпечатък и устойчив ръст на приходите ви.',
        'system_result' => 'Успешен бизнес',
        'system_steps' => [
            [
                'icon' => 'crown',
                'title' => 'Брандиране',
                'subtitle' => 'Визуален авторитет и доверие',
                'text' => 'Изграждаме идентичност с лого, визуална система и тоналност, които говорят с единен глас във всеки канал.',
            ],
            [
                'icon' => 'code',
                'title' => 'Уеб изработка',
                'subtitle' => 'Платформа за реални резултати',
                'text' => 'Разработваме бързи и интуитивни сайтове, проектирани да утвърждават бранда ви и да насочват потребителя към действие.',
            ],
            [
                'icon' => 'magnifying-glass',
                'title' => 'Видимост',
                'subtitle' => 'Стратегическо присъствие на пазара',
                'text' => 'Позиционираме бранда ви в търсачките, картите и новите дигитални платформи точно когато хората търсят вас.',
            ],
            [
                'icon' => 'chart-line',
                'title' => 'Маркетинг',
                'subtitle' => 'Прецизни кампании с ясна възвръщаемост',
                'text' => 'Управляваме рекламни канали с пълна прозрачност, за да свързвате всяка инвестиция с реални бизнес приходи.',
            ],
            [
                'icon' => 'envelope-open-text',
                'title' => 'Клиенти, които се връщат',
                'subtitle' => 'Устойчиви дългосрочни взаимоотношения',
                'text' => 'Активираме автоматизирани комуникационни потоци, които поддържат връзката жива и превръщат първия контакт в постоянни клиенти.',
            ],
            [
                'icon' => 'shield-halved',
                'title' => 'Грижа всеки месец',
                'subtitle' => 'Постоянна поддръжка и развитие',
                'text' => 'Гарантираме техническа сигурност, актуални промени и директна връзка с нас, когато ви трябва съдействие.',
            ],
        ],
        // Три причини да ни се доверите, под веригата (всичко е вярно за нас и е записано и другаде в сайта).
        'system_trust' => [
            ['icon' => 'tag', 'text' => 'Фиксирана цена, записана в офертата'],
            ['icon' => 'reply', 'text' => 'Отговор в рамките на един работен ден'],
        ],
        'title' => 'Къде губите клиенти?',
        'scenarios' => [
            ['label' => 'Сценарий 1', 'title' => 'Хубав сайт, който никой не намира', 'text' => "Когато сайтът се прави от едни хора, а рекламата от други, никой не носи отговорност за крайния резултат. Едните казват „сайтът е готов“, другите казват „проблемът е в сайта“, а вие плащате и на двете страни."],
            ['label' => 'Сценарий 2', 'title' => 'Плащате за реклама, но губите запитвания', 'text' => 'Наливате пари в Google и Meta реклама, но формите за контакт не са свързани правилно. Клиентите се опитват да се свържат с вас, запитванията се губят по трасето и парите за реклама отиват на вятъра.'],
            ['label' => 'Решението', 'title' => 'Всичко на едно място. С крайни резултати.', 'text' => "Поемаме целия процес, от кодирането на сайта и свързването на формите към вашия имейл или CRM до пълната настройка на рекламите.\n\nНосим отговорност за цялата система, от влизането на посетителя до първото запитване."],
        ],
    ],

    'home_engine' => [
        'title' => 'Компонентите на вашия дигитален двигател',
        'tech_title' => 'Технологична инфраструктура',
        'tech_tag' => 'Уеб платформата',
        'tech_items' => [
            ['title' => 'Оперативна стабилност и защита', 'text' => 'Модерна уеб архитектура, проектирана за бързо зареждане, пълна адаптация към мобилни устройства и устойчивост при висок трафик.'],
            ['title' => 'Търговски интеграции и разплащания', 'text' => 'Внедряване на съвременни платежни системи (Stripe, myPOS, Apple Pay, Google Pay) и автоматизирани методи за идентификация на потребителите.'],
            ['title' => 'Денонощен мониторинг и системна грижа', 'text' => 'Непрекъснат технически контрол и регулярни актуализации, гарантиращи пълна непрекъсваемост на вашите бизнес процеси.'],
            ['title' => 'Корпоративна комуникация и хостинг', 'text' => 'Конфигуриране и централизирана поддръжка на сървърна инфраструктура, домейни и служебни имейл адреси.'],
            ['title' => 'Автономно управление на съдържанието', 'text' => 'Интуитивен административен панел за самостоятелна промяна на цени, текстове и медийно съдържание с 1 клик, без зависимост от външни специалисти.'],
            ['title' => 'Киберсигурност и резервни копия', 'text' => 'SSL криптиране, защита от хакерски атаки и ежедневни резервни копия, които пазят сайта, данните и запитванията ви по всяко време.'],
        ],
        'growth_title' => 'Маркетинг, анализиране и позициониране',
        'growth_tag' => 'Растежът',
        'growth_items' => [
            ['title' => 'Бизнес анализиране и контрол на данните', 'text' => 'Интеграция на измервателни системи за точна проследяемост на всеки източник на трафик, реална конверсия и възвръщаемост.'],
            ['title' => 'Платена реклама в основните канали (Google, Meta, TikTok)', 'text' => 'Планиране, настройка и управление на таргетирани кампании в Google, Facebook, Instagram и TikTok с фокус върху директно генериране на запитвания и продажби.'],
            ['title' => 'Реклама и позициониране в AI платформи', 'text' => 'Стартиране и управление на рекламни формати в новото поколение AI системи (OpenAI, Perplexity), осигуряващи предимство и достъп до високоефективен потребителски трафик.'],
            ['title' => 'Оптимизация за търсачки и AI търсачки (SEO & AIO)', 'text' => 'Прецизно структуриране на данните, осигуряващо приоритетна органична видимост в Google Search, Google Maps и AI асистенти (ChatGPT, Gemini).'],
            ['title' => 'Автоматизация на маркетинговите процеси', 'text' => 'Изграждане на автоматизирани имейл комуникации за последващо ангажиране, задържане и увеличаване на повторните продажби.'],
            ['title' => 'Стратегическо съдържание и позициониране', 'text' => 'Създаване на целенасочени корпоративни текстове, които утвърждават авторитета на бранда и ви извеждат пред конкуренцията в сектора.'],
        ],
    ],

    'home_process' => [
        'title' => 'Как протича процесът',
        'subtitle' => 'Шест етапа от анализа до постоянната оптимизация',
        'text' => 'Изграждаме вашата дигитална система чрез ясна методология. Всеки етап има конкретна цел, ясни срокове и гарантира пълен контрол върху крайния резултат.',
        'steps' => [
            ['title' => 'Стратегически анализ', 'text' => 'Дълбоко проучване на бизнес модела, целевата аудитория и конкурентното позициониране на пазара.'],
            ['title' => 'Архитектура и план', 'text' => 'Паралелно проектиране на уеб структурата, продажбените фунии и точките за проследяване на данни.'],
            ['title' => 'Интерактивен прототип', 'text' => 'Преглед на работещ модел и окончателно съгласуване на концепцията преди техническото изпълнение.'],
            [
                'title' => 'Разработка и интеграции',
                'text' => 'Програмиране на платформата, защита на сигурността и пълно внедряване на аналитичните, SEO и комуникационни системи.',
            ],
            [
                'title' => 'Тестване и официален старт',
                'text' => 'Детайлна проверка на системната стабилност, мобилната съвместимост и бързината преди пускане в реална среда.',
            ],
            [
                'title' => 'Поддръжка и развитие',
                'text' => 'Постоянна грижа за техническото здраве на платформата и последващо разширяване на пазарното ви присъствие.',
            ],
        ],
    ],

    'home_contact' => [
        'title' => 'Готови ли сте за дигитална система, която работи за вашите продажби?',
        'text' => 'Разкажете ни за вашите бизнес цели. Ще се свържем с вас в рамките на един работен ден.',
    ],

    // Начална страница: доказателства под горната част, „С кого работим“, принципите, сайтовете по браншове и блогът.
    'home_trust' => [
        'eyebrow' => '',
        // Текстовете на собствениците (октомври 2026): сайтът е готова система, не визитка.
        // Стойностите са кратки, текстовете около един ред. „link“ (по желание) прави текста връзка към страница от сайта.
        'proof_label' => '',
        // Шестте светещи възела в мрежата на първия екран (една система, не отделни услуги). Празно = мрежата не се показва.
        'network_nodes' => ['Бранд', 'Сайт', 'Google', 'Реклами', 'Имейли', 'Грижа'],
        // Нов дизайн Г, четвърти кръг (одит на собствениците, ноември 2026). Четат се само от g-изгледите.
        // Трите точки под заглавието на началната страница и шестте услуги с номер, заглавие и текст (service = ключ в service_pages; празно води към всички услуги).
        'g_hero_points' => ['Прозрачно бюджетно планиране', 'AI за маркетинг и криейтив', 'Стратегически брандинг'],
        'g_parts' => [
            ['title' => 'Бранд идентичност и позициониране', 'text' => 'Изграждаме облик и тон на комуникация, които правят бранда ви разпознаваем и предпочитан от клиенти и бизнес партньори.', 'service' => ''],
            ['title' => 'Дигитални платформи & Сайтове', 'text' => 'Бързо, прегледно и удобно онлайн присъствие, което води посетителя стъпка по стъпка до бутона за контакт или покупка.', 'service' => 'website'],
            ['title' => 'Онлайн репутация & Локация', 'text' => 'Оптимизираме профила ви в Google Maps и търсачката, за да ви открива лесно всеки нов клиент и да вижда добрите ви отзиви.', 'service' => 'google'],
            ['title' => 'Кампании за запитвания & Продажби', 'text' => 'Показваме офертата ви само на хората, които търсят вашите решения в Google и AI, с пълна проследимост на запитванията.', 'service' => 'seo'],
            ['title' => 'Задържане & Връзка с клиентите', 'text' => 'Изпращаме автоматизирани и полезни имейли, които поддържат интереса на аудиторията и стимулират повторни поръчки и запитвания.', 'service' => 'email'],
            ['title' => 'Дигитална поддръжка & Защита', 'text' => 'Поемаме хостинга, сигурността и актуалността на сайта, за да работи безупречно, докато вие развивате бизнеса си.', 'service' => 'support'],
        ],
        // Проектите веднага след първия екран.
        'g_projects_title' => 'Проекти, създадени с мисъл за растеж',
        'g_projects_subtitle' => 'Разгледайте част от нашите персонализирани решения за различни индустрии. Всеки проект е изграден с фокус върху бързината, визията и високата конверсия.',
        // Начало (дизайн Г): текст под заглавието, когато се показват реалните проекти (иначе подзаглавието по-горе).
        'g_projects_real_text' => 'Реални сайтове на наши клиенти, показани на компютър и на телефон.',
        // Страница „Проекти“ (дизайн Г): заглавие и текст над реалните проекти, заглавие и текст над лентата със сайтове по браншове.
        'g_portfolio_title' => 'Реални проекти. Отворете ги и ги пробвайте.',
        'g_portfolio_lead' => 'Сайтове на фирми, за които работихме, и идеи как може да изглежда и да работи сайтът на бизнес като вашия.',
        'g_ideas_title' => 'Идеи за вашия бранш',
        'g_ideas_text' => 'Всяка идея е отделна страница, която можете да отворите и да пробвате.',
        // Реални отзиви и резултати от клиенти. Попълват се от администрацията; празният елемент не се показва.
        'testimonials' => [['quote' => '', 'name' => '', 'business' => '']],
        'results' => [['value' => '', 'text' => '']],
        // Пети кръг (13.11.2026): секция „Нашата цел“ вместо „Агенцията“ и текстът до контактната форма (само g).
        'g_goal_title' => 'Да подадем ръка на всеки бизнес, който има нужда от дигитално присъствие.',
        'g_goal_accent' => ['подадем ръка'],
        'g_goal_text' => 'Искаме да подкрепим всеки малък, среден и голям бизнес в България и в чужбина и истински да помогнем на всеки, който има нужда от дигитално присъствие. Работим като агенция, която вниква в детайла, говори ясно и остава до вас.',
        'g_contact_title' => 'Търсите екип, който наистина ще се потопи във вашия проект?',
        'g_contact_text' => 'Всеки детайл от изграждането, поддръжката и маркетинга се прави с прецизност и постоянна връзка с вас. Свържете се с нас за първоначален разговор. Ще анализираме нуждите ви и ще предложим ясен план.',
        // Лентата „Агенцията“ (концепция Г): заглавие, думите в цвят и три факта.
        'agency_title' => 'Стратегия, дизайн, технологии и маркетинг под един покрив.',
        'agency_accent' => ['под един покрив'],
        'agency_facts' => [
            ['title' => 'Фиксирана цена', 'text' => 'Записана в офертата'],
            ['title' => 'Отговор до един работен ден', 'text' => 'На всяко запитване'],
            ['title' => 'Месечен отчет', 'text' => 'Ясно какво е свършено'],
        ],
        'proof' => [
            ['value' => 'Google + Meta', 'text' => 'Рекламните кодове са настроени и измервате всяко запитване и продажба', 'link' => ''],
            ['value' => 'Моментално', 'text' => 'Всяко запитване отива във вашия имейл, телефон или CRM', 'link' => ''],
            ['value' => '1 клик', 'text' => 'Сами сменяте текстове и оферти, без да чакате никого', 'link' => ''],
            ['value' => 'Конверсия', 'text' => 'Дизайн и структура, създадени да превръщат посетителите в клиенти', 'link' => ''],
        ],
        'proof_cards' => [
            [
                'icon' => 'handshake',
                'title' => 'Партньор, който ви води стъпка по стъпка',
                'text' => 'Не ви оставяме сами в нито един момент. Анализираме бизнеса ви и правим всяка следваща стъпка заедно.',
            ],
            [
                'icon' => 'chart-line',
                'title' => 'Прецизен контрол над данните и бюджета',
                'text' => 'Разясняваме ви всяка цифра от Google и Meta рекламите. Знаете точно къде отива бюджетът ви и какви резултати носи той.',
            ],
            [
                'icon' => 'screwdriver-wrench',
                'title' => 'Лесно управление и пълна поддръжка',
                'text' => 'Обучаваме ви как да поддържате съдържанието си сами с лекота, но оставаме до вас, когато имате нужда от съвет или съдействие.',
            ],
            [
                'icon' => 'project-diagram',
                'title' => 'Изградено по доказан процес и световен стандарт',
                'text' => 'Проектираме платформата и маркетинга ви въз основа на реалното потребителско поведение спрямо нишата ви.',
            ],
        ],
        'engine_eyebrow' => 'Дигиталният двигател',
        'engine_center' => 'Дигитален двигател',
        'engine_title' => 'Анатомия на вашия дигитален двигател',
        'engine_subtitle' => 'Как изграждаме пътя от първия контакт до дългосрочната лоялност',
        'engine_button' => 'Разгледайте всички услуги в детайли',
        'engine_text' => 'Успехът не приключва с първата продажба. Нашият двигател обхваща целия път на клиента, от откриването на бранда до момента, в който той става постоянен и ви препоръчва на други. Изключете някое ниво вдясно и вижте къде се прекъсва веригата.',
        'funnel_levels' => [
            [
                'icon' => 'magnifying-glass',
                'stage' => 'Откриване',
                'tag' => 'Awareness',
                'works_title' => 'Стратегическо присъствие пред готови купувачи',
                'works_text' => 'Привличаме вниманието на аудиторията точно когато тя търси решение, позиционирайки ви начело в Google, картите и AI платформите.',
                'lesson' => 'Първото ниво, което отваря вратата към вашия бизнес.',
                'off_title' => 'Пълна липса на входящ поток',
                'off_text' => 'Никой не открива вашия бранд. Цялата система надолу остава празна.',
            ],
            [
                'icon' => 'eye',
                'stage' => 'Ангажиране',
                'tag' => 'Engagement',
                'works_title' => 'Създаване на интеракция и интерес',
                'works_text' => 'Задържаме вниманието на посетителите с полезна структура и съдържание, което ги кара да разгледат предложенията ви.',
                'lesson' => 'Моментът, в който аудиторията започва да ви познава и да се доверява.',
                'off_title' => 'Отлив на посетители',
                'off_text' => 'Хората идват на сайта, но напускат веднага, без да проявят реален интерес.',
            ],
            [
                'icon' => 'clipboard-list',
                'stage' => 'Обмисляне',
                'tag' => 'Consideration',
                'works_title' => 'Елиминиране на колебанията',
                'works_text' => 'Показваме ясни цени, доказателства и отговори на въпросите им, за да им помогнем да направят информиран избор.',
                'lesson' => 'Убеждаваме клиента, че вашият бизнес е правилното решение.',
                'off_title' => 'Изгубени ползи',
                'off_text' => 'Посетителите се колебаят и избират конкурентен бранд, който е представил услугата си по-ясно.',
            ],
            [
                'icon' => 'bag-shopping',
                'stage' => 'Продажба',
                'tag' => 'Purchase',
                'works_title' => 'Безпроблемна и лесна конверсия',
                'works_text' => 'Осигуряваме интуитивни форми за контакт, бързи бутони и сигурни пътеки, които правят покупката лесна и уверена.',
                'lesson' => 'Моментът на реалната сделка и превръщането на посетителя в клиент.',
                'off_title' => 'Загуба на финалната права',
                'off_text' => 'Интересът угасва заради сложни форми или липса на бърза връзка за поръчка.',
            ],
            [
                'icon' => 'shield-halved',
                'stage' => 'Въвеждане и поддръжка',
                'tag' => 'Adoption',
                'works_title' => 'Постоянна грижа след покупката',
                'works_text' => 'Осигуряваме техническа сигурност, насоки за работа и надеждна поддръжка, за да се чувства клиентът спокоен.',
                'lesson' => 'Първото впечатляващо преживяване след като е платил.',
                'off_title' => 'Технически срив и изоставяне',
                'off_text' => 'Клиентът остава сам след покупката при възникнал технически проблем или липса на поддръжка.',
            ],
            [
                'icon' => 'envelope-open-text',
                'stage' => 'Задържане и развитие',
                'tag' => 'Retention & Expansion',
                'works_title' => 'Интелигентни автоматизации за повторни продажби',
                'works_text' => 'Поддържаме активна връзка с клиентите, предлагаме им допълнителни решения и разширяваме стойността на работата с тях.',
                'lesson' => 'Превръщаме еднократния купувач в дългосрочен партньор.',
                'off_title' => 'Загубени дългосрочни приходи',
                'off_text' => 'Връзката прекъсва след първата сделка и губите потенциала за повторни поръчки.',
            ],
            [
                'icon' => 'users',
                'stage' => 'Лоялност и препоръки',
                'tag' => 'Loyalty',
                'works_title' => 'Брандове, които носят нови клиенти',
                'works_text' => 'Когато услугата и преживяването са безупречни, клиентите ви стават лоялни посланици и ви носят органични препоръки.',
                'lesson' => 'Най-мощното ниво, в което двигателите ви се самозахранват чрез доверие.',
                'off_title' => 'Липса на препоръки',
                'off_text' => 'Бизнесът ви разчита само на постоянни нови рекламни разходи, губейки силата на доволните клиенти.',
            ],
        ],
        // Фунията на „Дигиталния двигател“ (собствениците, ноември 2026): клиентите минават отгоре надолу през тези стъпки.
        // card = slug от services_page.cards (име, икона, линк); stage = кратко име на нивото във фунията.
        // Съобщенията на панела под фунията.
        'funnel_ok_title' => 'Всичко работи',
        'funnel_ok_text' => 'Клиентите ви откриват, разглеждат, избират ви, купуват, получават грижа, връщат се и ви препоръчват. Изключете едно ниво и вижте къде се прекъсва веригата.',
        'fit_eyebrow' => 'Нашите ценности',
        'values_title' => 'Нашите ценности',
        'values_subtitle' => 'Принципите, които гарантират реалния растеж на вашия бизнес',
        'values_text' => 'Работим с бизнеси, които имат продукт или услуга с потенциал и се нуждаят от по-добра видимост, пълна конверсия и устойчиво развитие. Обединяваме платформите, позиционирането, комуникациите и поддръжката в синхронизирана дигитална система.',
        'value_items' => [
            [
                'title' => 'Резултатите пред украсата',
                'text' => 'Всеки уеб елемент и структура са проектирани с една единствена цел, да насочат посетителя към обаждане, запитване или покупка. Дизайнът подчинява естетиката на бизнес конверсията.',
            ],
            [
                'title' => 'Точни данни вместо предположения',
                'text' => 'Всяка система стартира с пълна интеграция на проследяващи инструменти за анализ и позициониране. Разполагате с абсолютна прозрачност за източника на всяко запитване и продажба.',
            ],
            [
                'title' => 'Оперативна гъвкавост и бързина',
                'text' => 'Процесите са максимално съкратени. Промените, анализите и корекциите се случват в реално време, без тромави процедури и без излишно забавяне.',
            ],
            [
                'title' => 'Пълна собственост и контрол',
                'text' => 'Всички домейни, профили, достъпи и дигитални активи се регистрират изцяло на ваше име от първия ден. Запазвате пълна независимост и контрол над вашата собственост.',
            ],
        ],
        'fit_title' => 'Работим за растежа на вашия бизнес.',
        'fit_text' => 'Поемаме проекти, в които можем да гарантираме директно отражение върху растежа на бизнеса. Работим с бизнеси, които имат продукт, услуга или мечта, но имат нужда да бъдат видяни от повече хора.',
        // Надпис над списъка (по желание).
        'fit_list_label' => 'Партнираме си с',
        'fit_items' => [
            ['title' => 'Бизнеси с доказано качество и ограничен онлайн достъп', 'text' => 'Компании с отлична репутация на терен, които губят пазарен дял от конкуренти единствено заради липсата на точна дигитална видимост в търсачките и AI платформите.'],
            ['title' => 'Търговски структури, фокусирани върху чиста конверсия', 'text' => 'Организации, за които уеб платформата е основният инструмент за генериране на квалифицирани сделки, оферти и директни продажби.'],
            ['title' => 'Ръководители, инвестиращи срещу ясна възвръщаемост (ROI)', 'text' => 'Собственици, които изискват точен отчет за всяко инвестирано евро, пълен контрол върху данните и стриктно измерване на крайната печалба.'],
            ['title' => 'E-commerce брандове, търсещи максимална маржиналност', 'text' => 'Онлайн магазини, чиято цел е увеличаване на средната стойност на количката и максимален приход от всеки потребител.'],
        ],
        'principles_eyebrow' => 'Как мислим',
        'principles_title' => 'Една система вместо пет изпълнители.',
        'principles_text' => 'Правим това от 4 години. Сайтът, Google, имейлите и поддръжката работят заедно, когато ги прави един екип.',
        'principle_items' => [
            ['title' => 'Първо клиентът, после украсата', 'text' => 'Всяка страница води към едно действие. Това е обаждане, запитване или покупка. Дизайнът е в услуга на това.'],
            ['title' => 'Измерваме, не предполагаме', 'text' => 'Всеки сайт тръгва с Google Analytics и Search Console. Виждате откъде идват запитванията.'],
            ['title' => 'Ние сме с вас по пътя на реализирането', 'text' => 'Оставаме с вас и след пускането. Следим сайта, отговаряме до един работен ден и всеки месец ви пращаме отчет.'],
            ['title' => 'Всичко е на ваше име', 'text' => 'Домейнът, профилите и достъпите са ваши от първия ден. Ако решите да си тръгнете, взимате всичко.'],
        ],
        'demos_eyebrow' => 'Браншове',
        'demos_title' => 'Специализирани дигитални архитектури',
        'demos_subtitle' => 'Готови решения и работещи сайтове за конкретни бизнес ниши',
        'demos_text' => 'Разработихме сайтове за ключови сектори. Всеки от тях адресира специфичните предизвикателства на бранша, пътя на купувача и необходимите интеграции за генериране на запитвания.',
        'demos_count_label' => 'Сайта за сектори',
        'demos_count_text' => 'Разгледайте сайтовете, за да видите как структурата, дизайнът и фунията работят в реални условия за вашия сектор.',
        'industries_count_label' => 'Бизнес бранша',
        'industries_count_text' => 'Решения, проектирани спрямо специфичните нужди, поведението на клиентите и оперативните процеси в съответната ниша.',
        'blog_eyebrow' => 'Анализи и съвети',
        'blog_title' => 'Пишем за това, което работи.',
        'blog_text' => 'Практични статии за сайтове, Google, AI търсене и имейли.',
        'contact_eyebrow' => 'Следващата стъпка',
    ],

    // Страница „Услуги“ (/uslugi): четирите компонента и един общ призив след тях.
    'services_page' => [
        'title' => 'Архитектурата на вашия дигитален успех',
        'intro' => 'Не предлагаме разпокъсани услуги. Внедряваме 4-те задължителни елемента, които превръщат онлайн присъствието ви в работещ търговски канал.',
        'cards' => [
            [
                'slug' => 'websites', 'icon' => 'code', 'label' => 'Уеб архитектура и инфраструктура (Уеб основата)',
                'title' => 'Уеб платформа, проектирана да продава',
                'tag' => 'Бързина, визия и мобилна съвместимост без компромиси.',
                'description' => 'Изграждаме съвременни сайтове, съобразени с поведението на вашите купувачи. Светкавично зареждане, интуитивен дизайн и улеснено плащане с един клик.',
                'includes' => ['Интеграции за онлайн плащания (Stripe, myPOS, Apple Pay)', 'Вход с един клик през Google и Facebook', 'Мобилна оптимизация за максимална конверсия'],
            ],
            [
                'slug' => 'geo-seo', 'icon' => 'magnifying-glass', 'label' => 'Бизнес анализиране и SEO/GEO позициониране (Видимост и откриваемост)',
                'title' => 'GEO, SEO и позициониране в AI',
                'tag' => 'Бъдете първият избор в Google и новите AI търсачки.',
                'description' => 'Традиционното търсене се променя. Ние структурираме сайта ви така, че да бъде лесно откриваем на местно ниво (Google Maps) и препоръчван от AI асистенти (ChatGPT, Gemini).',
                'includes' => ['Настройка на Google Analytics и пълно проследяване на трафика', 'Локално SEO и профил в Google Business', 'Оптимизация за търсене чрез изкуствен интелект (AIO)'],
            ],
            [
                'slug' => 'email', 'icon' => 'envelope-open-text', 'label' => 'Маркетингова автоматизация и конверсии (Задържане и продажби)',
                'title' => 'Автоматизация на продажбите',
                'tag' => 'Превърнете еднократните посетители в лоялни клиенти.',
                'description' => 'Изграждаме интелигентни имейл системи, които комуникират с клиентите ви в най-важните моменти. Автоматично, без нужда от ваша ръчна намеса.',
                'includes' => ['Автоматични имейл фунии след запитване или покупка', 'Настройка на водещи платформи (Klaviyo, Mailchimp, Brevo)', 'Гарантирана доставяемост директно във входящата поща'],
            ],
            [
                'slug' => 'monitoring', 'icon' => 'shield-halved', 'label' => 'Оперативна сигурност и непрекъсваемост (Поддръжка)',
                'title' => 'Техническа грижа и сигурност 24/7',
                'tag' => 'Спокойствие, че сайтът ви работи безупречно всеки ден.',
                'description' => 'Поемаме цялостното техническо здраве на платформата ви, за да не губите клиенти и приходи поради срив, бавна скорост или хакерски атаки.',
                'includes' => ['24/7 мониторинг за достъпност и незабавна реакция', 'Регулярни резервни копия (Backups) и защита от спам', 'Постоянни обновления и оптимизация на скоростта'],
            ],
        ],
        'cta_title' => 'Имате нужда от цялостната система или от отделен компонент?',
        'cta_button' => 'Обсъдете проекта си с нас',
        // Нов дизайн Г, трети кръг: заглавие и текст на страницата и интерактивният панел (само g-изгледите).
        'g_title' => 'Спрете да купувате дигитални услуги. Време е да изградите дигитален актив.',
        'g_text' => 'Всеки бизнес заслужава дигиталните му инструменти да работят в негова полза. Затова обединяваме 7 ключови процеса в един общ механизъм, който движи бизнеса ви напред. Ето какво стои в основата на този механизъм.',
        'g_panel' => [
            'title' => 'Проверете как работи системата ви в момента',
            'text' => 'Изберете активните си канали и инструменти от списъка. Системата ще ви покаже доколко те работят заедно и къде имате свободен потенциал за растеж.',
            'presets_label' => 'Примерно ниво',
            'preset_start' => 'Стартиращ бизнес',
            'preset_ads' => 'Бизнес с реклама',
            'preset_full' => 'Пълна система',
            'switches' => [
                'Google Бизнес профил',
                'SEO и видимост в AI търсачки',
                'Реклама в Google и Meta',
                'Единен и разпознаваем бранд',
                'Бърз мобилен сайт',
                'Ясен път до контакт на всяка страница',
                'Автоматични имейли и проследяване',
            ],
            'active_label' => 'Активни елементи',
            'of' => 'от',
            'msg_low' => 'В момента разчитате основно на препоръки. Свързването на останалите процеси ще ви донесе постоянен поток от нови клиенти.',
            'msg_traffic' => 'Плащате за трафик, но сайтът ви изпуска готови клиенти. Оправете основата, за да не губите бюджет.',
            'msg_base' => 'Имате добър сайт, който е готов да продава, но твърде малко хора го намират. Време е да пуснем трафика.',
            'msg_mixed' => 'Имате добра база, но веригата се къса между отделните стъпки. Добавянето на останалите елементи ще вдигне резултатите от това, което вече правите.',
            'msg_full' => 'Системата ви е подредена. Тук вече работим за фина настройка и увеличаване на обема.',
            'button' => 'Вижте как да допълним липсващото',
            // При 6 и 7 от 7 няма какво да се допълва, бутонът кани на разговор.
            'button_full' => 'Поговорете с нас за фина настройка',
        ],
    ],

    // Отделни страници за всяка услуга (/uslugi/{slug}, подменю „Услуги“). Ключът е общ за двата езика;
    // slug е адресът на съответния език. package = име от 'plans' (или null), където услугата е включена.
    'service_pages' => [
        'website' => [
            'blog_category' => 'sajtove',
            'slug' => 'izrabotka-na-sait', 'icon' => 'code', 'menu' => 'Изработка на сайт',
            'title' => 'Изработка на сайт, който продава',
            'seo_title' => 'Професионална изработка на уеб сайт | Creatium Lab',
            'seo_description' => 'Бърз, модерен сайт с форми за запитване, резервации и онлайн плащане. Фиксирана цена [[plan:0:from]] [[plan:0:monthly]] на месец и одобрение преди пускане.',
            'lead' => 'Бърз, модерен сайт, който превръща посетителите в запитвания. Виждате го на демо, преди да тръгне.',
            'g_what' => 'Правим ви сайт, който се зарежда бързо на телефон и води посетителя до обаждане, запитване или резервация.',
            'problems' => ['Сайтът е бавен или се чупи на телефон', 'Хората не намират как да ви пишат или да се обадят', 'Всяка промяна чака програмист със седмици'],
            'includes' => [
                'Дизайн първо за телефон, който се зарежда за секунди',
                'Форми за запитване, бутон за обаждане и Google Maps',
                'Резервации и онлайн плащане (Stripe, myPOS, Apple Pay)',
                'Служебни имейли на вашия домейн',
                'Лесно управление на текстове, цени и снимки',
                'Демо преглед и старт след вашето одобрение',
            ],
            'result' => 'Сайт, който работи като търговец 24/7 и събира запитвания, докато вие работите.',
            'package' => 0,
            'faq' => [
                ['Колко време отнема?', 'Обикновено от 1 до 2 седмици, според обема на съдържанието. Срокът е в предложението преди старта.'],
                ['Мога ли да си сменям текстовете сам?', 'Да. Цени, снимки и текстове се сменят от прост панел. А ако нямате време, промените са включени в месечната поддръжка.'],
                ['Какво става, ако не ми хареса?', 'Затова има демо преглед. Нанасяме корекциите и пускаме сайта едва след вашето одобрение.'],
            ],
            // Design G only (brief of the owners, 18.11.2026): the first screen, problems, process, FAQ and the data of the visuals. The keys above stay as they are for the current design, Kreo and llms.txt.
            'g_direction' => 'website',
            'g_hero_title' => 'Вашият бизнес заслужава уебсайт, който внушава доверие още в първата секунда',
            'g_hero_text' => 'Всяка инвестиция в реклама или препоръка минава през сайта ви. Ако той изглежда остарял, зарежда бавно или обърква посетителя, вие буквално подарявате готови клиенти на конкуренцията. Изграждаме дигитално присъствие за компании в България и чужбина, което превръща вниманието в реални разговори и сделки.',
            'g_button' => 'Обсъдете проекта си с нас',
            'g_form' => [
                'name' => 'Име и фамилия',
                'email' => 'Служебен имейл',
                'phone' => 'Телефон',
                'site' => 'Текущ сайт (ако имате)',
                'message' => 'Кратко описание на проекта',
            ],
            'g_problems_title' => 'Защо повечето фирмени сайтове всъщност струват скъпо на собствениците си',
            'g_problems_intro' => 'Истинската цена на един слаб уебсайт не е сумата, която сте платили за него. Истинската цена са десетките клиенти всеки месец, които са влезли, не са намерили бърз отговор и са затворили страницата завинаги.',
            'g_problems' => [
                ['title' => 'Първото впечатление се формира за по-малко от три секунди', 'text' => 'Посетителят не чете кода ви и не се интересува какви технологии ползвате. Той усеща дали пред него стои сериозна, подредена компания или бизнес, който не обръща внимание на детайлите.'],
                ['title' => 'Мобилният телефон е основният ви търговски обект', 'text' => 'По-голямата част от хората търсят услуги в движение. Ако сайтът ви изисква приближаване с пръсти, ако бутоните са дребни или страницата мисли твърде дълго, клиентът губи търпение и избира следващия резултат в Google.'],
                ['title' => 'Посетителят има нужда да бъде воден', 'text' => 'Подреждаме всяка страница като добре структуриран търговски разговор. Отговаряме на въпросите му точно в реда, в който възникват в главата му, и му даваме лесен начин да се свърже с вас.'],
                ['title' => 'Свободата да развивате бизнеса си без технически спирачки', 'text' => 'Предаваме ви система, която е лесна и логична за управление от вашия собствен екип, без да чакате програмист за всяка смяна на цена или снимка.'],
            ],
            'g_process_title' => 'Как превръщаме идеята ви в работещ дигитален актив',
            'g_process' => [
                ['title' => 'Стратегическа сесия и архитектура', 'text' => 'Разбираме кои услуги ви носят най-висок марж, какви са възраженията на клиентите ви и как да структурираме сайта така, че да продава най-силното ви предложение.', 'short' => 'Стратегия', 'days' => 'Ден 1 до 2'],
                ['title' => 'Изработка на реална, жива демо версия', 'text' => 'Изграждаме работеща версия на сайта, която отваряте на собствения си телефон и компютър, за да усетите скоростта, логиката и визията в реална среда.', 'short' => 'Живо демо', 'days' => 'Ден 3 до 7'],
                ['title' => 'Прецизиране до последния детайл', 'text' => 'Минаваме заедно през всяка секция, всяко заглавие и всеки бутон. Нанасяме нужните корекции, докато не сте напълно сигурни в резултата.', 'short' => 'Корекции', 'days' => 'Ден 8 до 10'],
                ['title' => 'Официален старт и пълна измеримост', 'text' => 'Свързваме домейна, настройваме служебните имейли и внедряваме проследяване на всяко обаждане и запитване. Цялото изграждане и последващата техническа грижа са обединени в пакет Core Изграждане от €200 на месец.', 'short' => 'Официален старт', 'days' => 'Ден 11 до 14'],
            ],
            'g_faq' => [
                ['q' => 'Колко време отнема целият процес?', 'a' => 'Обикновено между една и две седмици след като уточним структурата и основните материали за бизнеса ви.'],
                ['q' => 'Ами ако нямаме готови текстове и снимки?', 'a' => 'На база един задълбочен разговор за вашия бизнес, нашият екип ще напише убедителни, човешки текстове, които говорят на езика на вашите клиенти.'],
                ['q' => 'Каква е сигурността ни, че крайният резултат ще ни хареса?', 'a' => 'Работим с реално демо. Сайтът не излиза пред света, докато не го видите, тествате и одобрите лично.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Сайт на телефон и на компютър',
                    'badges' => ['Скорост 99 от 100', 'Директно обаждане с 1 клик', 'Мобилна архитектура'],
                ],
                'v2' => [
                    'label' => 'Скорост и загуба на клиенти',
                    'bars' => [
                        ['name' => 'Creatium Lab стандарт', 'time' => '1.2 секунди зареждане', 'share' => 27, 'result' => '92% задържани посетители', 'good' => true],
                        ['name' => 'Масов шаблонен сайт', 'time' => '4.5 секунди зареждане', 'share' => 100, 'result' => '53% напуснали преди отваряне', 'good' => false],
                    ],
                ],
                'v3' => ['label' => 'Времева линия на изграждането'],
            ],
        ],
        'seo' => [
            'blog_category' => 'google-i-ai-tarsene',
            'slug' => 'seo-i-ai-vidimost', 'icon' => 'magnifying-glass', 'menu' => 'SEO и видимост в AI',
            'title' => 'Видимост в Google, Google Maps и AI асистентите',
            'seo_title' => 'SEO и AI видимост, видимост в ChatGPT | Creatium Lab',
            'seo_description' => 'Излизайте в Google, Google Maps и в отговорите на ChatGPT и Gemini, когато клиентите търсят точно това, което предлагате.',
            'lead' => 'SEO и AI видимост за малкия бизнес. Хората вече питат Google и ChatGPT „кой е най-добрият наблизо“. Правим така, че отговорът да сте вие.',
            'g_what' => 'Подреждаме сайта и профилите ви така, че клиентите да ви намират в Google, в Google Maps и в отговорите на ChatGPT.',
            'problems' => ['Конкурентите излизат преди вас в Google Maps', 'Сайтът го има, но никой не го намира', 'Не знаете откъде идват клиентите'],
            'includes' => [
                'Локално SEO за Google Maps и търсения „наблизо“',
                'Оптимизация за AI търсачки (ChatGPT, Gemini)',
                'Структурирани данни за бизнеса (schema)',
                'Google Analytics и проследяване на запитванията',
                'Съдържание и статии, които довеждат купувачи',
                'Месечен отчет с позиции, запитвания и как AI асистентите описват бизнеса',
            ],
            'result' => 'Повече хора ви намират сами, точно когато търсят вашата услуга.',
            'package' => 1,
            'faq' => [
                ['Кога се виждат резултати?', 'Първите подобрения в Google Maps често се виждат до 1 или 2 месеца. SEO е натрупване и всеки месец работи за следващия.'],
                ['Какво е видимост в AI?', 'AI асистентите препоръчват бизнеси, които описват ясно какво правят и къде. Подреждаме сайта и профилите ви така, че да ги разбират.'],
                ['Гарантирате ли първо място?', 'Никой честен специалист не гарантира позиция. Гарантираме работата и прозрачен месечен отчет какво се е променило.'],
                ['Какво е GEO?', 'GEO е кратко за Generative Engine Optimization, тоест подреждане на сайта и профилите ви така, че AI асистентите да ви разбират и да ви цитират. Докато SEO търси място в списъка на Google, GEO цели да сте част от самия отговор на ChatGPT, Gemini или Perplexity. Двете работят заедно, защото AI търсачките се опират на същите ясни страници, структурирани данни и доверие към бизнеса.'],
                ['Как да съм видим в ChatGPT?', 'Нужно е сайтът да казва ясно кои сте, какво правите и къде работите, и да има структурирани данни, отзиви и профили, които се подкрепят едни други. Ние подреждаме тези неща и всеки месец проверяваме как AI асистентите описват бизнеса ви. Никой не може да гарантира конкретно споменаване, затова показваме какво е променено и какво се вижда.'],
                ['Какво включва SEO и AI видимост?', 'Включва техническа проверка на сайта, локално SEO за Google Maps, структурирани данни, съдържание за търсенията на клиентите ви и подредба за AI асистентите. Всеки месец получавате отчет с позиции, запитвания и как AI асистентите описват бизнеса ви. Работата е част от месечния пакет, без отделна такса за старт.'],
            ],
            'g_direction' => 'seo',
            'g_hero_title' => 'Бъдете брандът, който Google показва и AI асистентите препоръчват по име',
            'g_hero_text' => 'Начинът, по който хората търсят и избират фирми, се промени завинаги. Днес клиентите ви питат директно ChatGPT, Gemini и Perplexity на кого да се доверят. Комбинираме задълбочено SEO с Generative Engine Optimization, за да превърнем компанията ви в разпознаваем авторитет във вашата ниша.',
            'g_button' => 'Поискайте анализ на видимостта си',
            'g_problems_title' => 'Защо старата формула за SEO вече не е достатъчна',
            'g_problems' => [
                ['title' => 'Разговорното търсене измества кратките фрази', 'text' => 'Клиентите питат изкуствения интелект коя фирма има реален опит, какви са отзивите и на какво да обърнат внимание. Ако брандът ви не присъства в тези отговори, отпадате от избора още в началото.'],
                ['title' => 'Доверието се гради чрез експертна дълбочина', 'text' => 'Алгоритмите на Google и големите езикови модели разпознават кога един сайт е написан повърхностно и кога зад него стои истинска експертиза.'],
                ['title' => 'Високите позиции без продажби са само суета', 'text' => 'Фокусираме усилията си върху търсенията с високо търговско намерение, където потребителят търси партньор за покупка или договор.'],
                ['title' => 'Сложният пазар изисква прецизна стратегия', 'text' => 'Изграждаме система, която натрупва стойност месец след месец и намалява зависимостта ви от скъпи платени реклами.'],
            ],
            'g_process_title' => 'Нашата система за видимост в търсачките',
            'g_process' => [
                ['title' => 'Дълбока диагностика на текущото състояние', 'text' => 'Анализираме техническото здраве на сайта ви, профила на конкурентите и начина, по който AI платформите описват вашата компания в момента.'],
                ['title' => 'Изграждане на тематичен авторитет', 'text' => 'Свързваме търговските ви страници с детайлни експертни материали, които доказват опита ви.'],
                ['title' => 'Техническа безупречност и структурирани данни', 'text' => 'Внедряваме Schema маркъп и оптимизираме скоростта, за да могат ботовете на Google, Bing и AI търсачките да цитират информацията ви без усилие.'],
                ['title' => 'Външен авторитет и беклинкове', 'text' => 'Изграждаме реални споменавания на бранда и качествени връзки от авторитетни издания.'],
            ],
            'g_faq' => [
                ['q' => 'Кога можем да очакваме реална възвръщаемост от SEO и GEO?', 'a' => 'Първите сериозни движения в класирането и споменаванията обикновено се виждат между втория и третия месец, а устойчивият поток от запитвания обикновено се разгръща напълно след четвъртия месец.'],
                ['q' => 'Как измервате успеха на работата си?', 'a' => 'Следим позициите по ключови търговски думи, цитиранията в AI отговорите, органичния трафик и реалните запитвания и обаждания, дошли от търсене.'],
                ['q' => 'Какво е GEO?', 'a' => 'GEO е кратко за Generative Engine Optimization, тоест подреждане на сайта и профилите ви така, че AI асистентите да ви разбират и да ви цитират. Докато SEO търси място в списъка на Google, GEO цели да сте част от самия отговор на ChatGPT, Gemini или Perplexity. Двете работят заедно, защото AI търсачките се опират на същите ясни страници, структурирани данни и доверие към бизнеса.'],
                ['q' => 'Как да съм видим в ChatGPT?', 'a' => 'Нужно е сайтът да казва ясно кои сте, какво правите и къде работите, и да има структурирани данни, отзиви и профили, които се подкрепят едни други. Ние подреждаме тези неща и всеки месец проверяваме как AI асистентите описват бизнеса ви. Никой не може да гарантира конкретно споменаване, затова показваме какво е променено и какво се вижда.'],
                ['q' => 'Какво включва SEO и AI видимост?', 'a' => 'Включва техническа проверка на сайта, локално SEO за Google Maps, структурирани данни, съдържание за търсенията на клиентите ви и подредба за AI асистентите. Всеки месец получавате отчет с позиции, запитвания и как AI асистентите описват бизнеса ви. Работата е част от месечния пакет, без отделна такса за старт.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'AI асистент препоръчва вашия бранд като цитиран източник',
                    'assistant' => 'AI асистент',
                    'question' => 'Коя е най-надеждната компания във вашия сектор?',
                    'answer' => 'Най-често препоръчвана е',
                    'brand' => 'Вашият бранд',
                    'link' => 'vashiyatsait.bg',
                    'cited' => 'Цитиран източник',
                ],
                'v2' => [
                    'label' => 'Рамка за AI видимост',
                    'pillars' => [
                        ['icon' => 'magnifying-glass', 'title' => 'Релевантност', 'text' => 'Директни отговори на въпроси'],
                        ['icon' => 'shield-halved', 'title' => 'Авторитет', 'text' => 'Споменавания и беклинкове'],
                        ['icon' => 'code', 'title' => 'Структура', 'text' => 'Schema маркъп и чист код'],
                        ['icon' => 'users', 'title' => 'Присъствие', 'text' => 'Обсъждания в индустрията'],
                    ],
                ],
                'v3' => [
                    'label' => 'Платени реклами и SEO с GEO за период от 12 месеца',
                    'ads' => 'Платени реклами',
                    'ads_note' => 'Трафикът спира в секундата, в която спрете бюджета',
                    'seo' => 'SEO и GEO',
                    'seo_note' => 'Постоянно натрупване на органичен трафик и ниска цена на запитване във времето',
                    'from' => 'Месец 1',
                    'to' => 'Месец 12',
                ],
            ],
        ],
        'google' => [
            'blog_category' => 'google-i-ai-tarsene',
            'slug' => 'google-profil-i-otzivi', 'icon' => 'location-dot', 'menu' => 'Google профил и отзиви',
            'title' => 'Google профил и отзиви',
            'seo_title' => 'Google Business профил и отзиви | Creatium Lab',
            'seo_description' => 'Попълнен Google Business профил, отговори на всеки отзив и повече нови отзиви. Излизайте по-високо в Google Maps.',
            'lead' => 'За много клиенти първото впечатление не е сайтът ви, а профилът ви в Google Maps. Грижим се той да печели.',
            'g_what' => 'Поддържаме профила ви в Google Maps актуален и отговаряме на отзивите, за да ви избират повече хора.',
            'problems' => ['Отзивите стоят без отговор, а лошите плашат нови клиенти', 'Работното време, снимките или телефонът са остарели', 'Конкурент с по-добър профил излиза преди вас'],
            'includes' => [
                'Пълна настройка на Google Business профила',
                'Отговор на всеки отзив, добър и лош, до 1 или 2 дни',
                'Снимки, услуги, цени и работно време, винаги актуални',
                'Публикации в профила с оферти и новини',
                'QR код и линк, с които клиентите оставят отзив',
                'Месечен отчет с показвания, обаждания и маршрути',
            ],
            'result' => 'Профил, който изглежда активен и надежден, излиза по-високо в Google Maps и носи обаждания.',
            'package' => 1,
            'note' => 'Може и като отделна месечна услуга. Цената е след кратък разговор.',
            'faq' => [
                ['Защо да отговарям на отзивите?', 'Google и хората виждат кои бизнеси отговарят. Отговорът на лош отзив показва на следващите клиенти, че ви пука.'],
                ['Ще пишете ли от мое име?', 'Да, в тона на вашия бизнес. Преди това се разбираме какво можем да обещаваме и какво не.'],
                ['Може ли да купувате отзиви?', 'Не. Фалшивите отзиви нарушават правилата на Google. Помагаме ви да събирате истински отзиви от доволни клиенти.'],
            ],
            // SEO фаза 2.1: местни примери с контекстни връзки. `{link}` се заменя с връзка към страницата за бранша (само на български).
            'local_examples' => [
                'title' => 'Как изглежда това при различни местни бизнеси',
                'intro' => 'Профилът в Google отговаря на въпросите на клиента преди да стигне до сайта ви. Какви са тези въпроси, зависи от бизнеса.',
                'items' => [
                    ['title' => 'Адвокатска кантора', 'text' => 'Човек с проблем проверява адреса, работното време и отзивите, преди да се обади. В профила описваме областите, по които кантората работи, а подробностите за всяка остават на сайта. Как се подрежда такъв сайт, описахме за {link}.', 'industry' => 'advokat', 'link_text' => 'адвокатски кантори'],
                    ['title' => 'Къща за гости', 'text' => 'Гостът гледа снимките, мястото на картата и отзивите от последния сезон. Актуалните снимки и отговорите на въпроси за паркиране или животни спестяват обаждания. Дати и цени по стаи показва {link}.', 'industry' => 'kashta-za-gosti', 'link_text' => 'сайтът на къщата за гости'],
                    ['title' => 'Агенция за недвижими имоти', 'text' => 'Клиентът търси агенция в квартала и чете как отговаряте на отзивите. Адресът на офиса и районите, в които работите, трябва да съвпадат с тези на сайта. Обявите и заявките за оглед са работа на {link}.', 'industry' => 'nedvizhimi-imoti', 'link_text' => 'сайта на агенцията'],
                    ['title' => 'Фитнес зала', 'text' => 'Тук решават часовете, паркирането и дали залата е близо. Проверяваме работното време преди празници и качваме снимки от самата зала. Графикът и пробната тренировка имат място на {link}.', 'industry' => 'fitnes', 'link_text' => 'сайта на залата'],
                ],
            ],
            'g_direction' => 'google',
            'g_hero_title' => 'Превърнете локалните търсения в постоянен поток от обаждания и клиенти на място',
            'g_hero_text' => 'Когато някой търси услуга във вашия град, той не рови на трета страница в Google. Той отваря картата, гледа първите три резултата, сравнява звездите и звъни. Помагаме на бизнеса ви да заеме точно тези позиции и да спечели доверието на клиента преди конкурентите.',
            'g_button' => 'Оптимизирайте Google профила си',
            'g_problems_title' => 'Защо локалната репутация е най-ценният ви търговски актив',
            'g_problems' => [
                ['title' => 'Картата на Google е първият филтър на потребителя', 'text' => 'Позицията в локалния пакет (първите три резултата на картата) носи лъвския пай от всички обаждания в района.'],
                ['title' => 'Социалното доказателство решава колебанието', 'text' => 'Човек вярва повече на петдесет реални мнения от други клиенти, отколкото на най-скъпата реклама.'],
                ['title' => 'Живият профил печели пред алгоритъма', 'text' => 'Google награждава бизнесите, които поддържат информацията си актуална, публикуват новости и общуват с аудиторията си.'],
            ],
            'g_process_title' => 'Как превръщаме профила ви в магнит за клиенти',
            'g_process' => [
                ['title' => 'Пълен одит и прецизна конфигурация', 'text' => 'Изчистваме техническите грешки, премахваме дублирани записи, подбираме точните категории и описваме детайлно всяка ваша услуга.'],
                ['title' => 'Визуално присъствие, което вдъхва сигурност', 'text' => 'Подреждаме галерията с реални, качествени кадри на вашия обект, екип и работа.'],
                ['title' => 'Лесна система за събиране на отзиви', 'text' => 'Внедряваме директен механизъм с линк или QR код, чрез който доволните ви клиенти оставят оценка с две докосвания на телефона.'],
                ['title' => 'Професионална комуникация и активност', 'text' => 'Поддържаме профила жив чрез регулярни публикации и изготвяме професионални отговори на всеки отзив.'],
            ],
            'g_faq' => [
                ['q' => 'Какво правим, ако имаме несправедливи или фалшиви негативни отзиви?', 'a' => 'Когато отзивът нарушава правилата на Google, подаваме аргументиран сигнал за премахване. В останалите случаи пишем спокоен, професионален отговор, който обръща ситуацията във ваша полза.'],
                ['q' => 'Колко бързо се вижда резултатът от тази услуга?', 'a' => 'Обикновено ръстът в прегледите на профила и директните обаждания се усеща още в рамките на първите три до четири седмици.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Топ 3 резултата в Google Maps с вашия бизнес на първо място',
                    'name' => 'Вашият бизнес',
                    'rating' => '4.9',
                    'stars' => 'звезди',
                    'open' => 'Отворено сега',
                    'photos' => 'Актуални снимки',
                    'call' => 'Обади се',
                    'route' => 'Упътване',
                    'rank' => '1',
                ],
                'v2' => [
                    'label' => 'Профил преди и след оптимизация',
                    'before' => ['tag' => 'Преди оптимизация', 'name' => 'Непълен профил', 'big' => '3.8', 'sub' => 'звезди', 'fig' => 'stars-low', 'items' => ['Без снимки', 'Без отговори']],
                    'after' => ['tag' => 'След оптимизация', 'name' => 'Оптимизиран профил', 'big' => '4.9', 'sub' => 'звезди', 'fig' => 'stars-high', 'items' => ['Описани услуги', 'Редовни публикации', 'Висок брой директни обаждания']],
                ],
            ],
        ],
        'email' => [
            'blog_category' => 'imeyl-kampanii',
            'slug' => 'imeyl-marketing', 'icon' => 'envelope-open-text', 'menu' => 'Имейл маркетинг',
            'title' => 'Имейл маркетинг и автоматизации',
            'seo_title' => 'Имейл маркетинг и автоматични имейли | Creatium Lab',
            'seo_description' => 'Автоматични имейли след запитване, резервация или покупка. Връщайте клиентите отново, без ръчна работа.',
            'lead' => 'Да намериш нов клиент е скъпо. Имейлите връщат тези, които вече ви познават, автоматично.',
            'g_what' => 'Изпращаме полезни имейли до клиентите, които вече ви познават, за да се връщат и да поръчват отново.',
            'problems' => ['Клиентите идват веднъж и забравят за вас', 'Отговаряте на запитвания ръчно и късно', 'Списъкът с контакти стои неизползван'],
            'includes' => [
                'Форма и поп-ъп, които събират абонати',
                'Приветствие и автоматичен отговор след запитване',
                'Напомняне за изоставена количка',
                'Имейли след покупка със съвети, допълнения и молба за отзив',
                'Кампании в Brevo, Mailchimp или Klaviyo',
                'Входяща поща, не спам, и отчет за продажбите',
            ],
            'result' => 'Клиенти, които се връщат, и запитвания, на които се отговаря веднага, дори в почивния ден.',
            'package' => 1,
            'faq' => [
                ['Нямам списък с имейли. Има ли смисъл?', 'Да. Започваме със събиране на адреси чрез форма на сайта, отстъпка за абонамент и имейл след покупка.'],
                ['Няма ли да дразним клиентите?', 'Пишем рядко и полезно, с линк за отписване във всяко писмо. Така хората остават.'],
                ['В съответствие с GDPR ли е?', 'Да. Има съгласие, отписване с един клик и само нужните данни.'],
            ],
            'g_direction' => 'email',
            'g_hero_title' => 'Директен достъп до хората, които взимат решения във вашия сектор',
            'g_hero_text' => 'Социалните мрежи променят алгоритмите си всеки месец, а цената на клик в рекламите расте непрекъснато. Имейл маркетингът остава единственият канал, който притежавате изцяло. Изграждаме прецизни B2B кампании и автоматизации, които започват реални бизнес разговори без агресия и спам.',
            'g_button' => 'Стартирайте прецизна кампания',
            'g_problems_title' => 'Защо директната имейл комуникация работи, когато всичко друго се оскъпява',
            'g_problems' => [
                ['title' => 'Независимост от рекламни платформи', 'text' => 'Не се събуждате със страх дали рекламният ви акаунт е блокиран или дали цената на клик е скочила двойно.'],
                ['title' => 'Хирургическа точност при подбора на контакти', 'text' => 'Използваме специализирана система за откриване и валидиране на корпоративни контакти, за да стига предложението ви директно до управители и директори в България и чужбина.'],
                ['title' => 'Постоянство без досада', 'text' => 'Настройваме интелигентни последващи писма, които напомнят за вас с допълнителна стойност и превръщат първоначалното мълчание в уговорена среща.'],
            ],
            'g_process_title' => 'Как изграждаме успешна имейл система',
            'g_process' => [
                ['title' => 'Безупречна техническа репутация', 'text' => 'Настройваме защитните протоколи и подготвяме изпращащите домейни така, че писмата ви да влизат в основната поща.'],
                ['title' => 'Сегментиране и проверка на базата', 'text' => 'Подбираме фирмите по индустрия, размер и локация, след което проверяваме валидността на всеки адрес.'],
                ['title' => 'Текстове, които се четат с интерес', 'text' => 'Пишем кратки, ясни и уважителни писма, фокусирани изцяло върху ползата за вашия потенциален партньор.'],
                ['title' => 'Проследяване и оптимизация', 'text' => 'Следим кликовете и отговорите, за да увеличим броя на реалните бизнес запитвания.'],
            ],
            'g_faq' => [
                ['q' => 'Има ли риск основният ни фирмен имейл да пострада при B2B кампании?', 'a' => 'Рискът е сведен до минимум. Винаги работим през отделни, специално подготвени поддомейни и спазваме строги дневни лимити.'],
                ['q' => 'Какъв резултат можем да очакваме от една кампания?', 'a' => 'Измерваме успеха по броя на реалните отговори от заинтересовани компании и започнатите търговски разговори.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Писмото минава през верификация и влиза в папка Основни, не в Спам',
                    'letter' => 'Вашето писмо',
                    'verify' => 'Верификация',
                    'checks' => ['SPF', 'DKIM', 'DMARC'],
                    'inbox' => 'Входяща кутия',
                    'folders' => [['name' => 'Основни', 'on' => true], ['name' => 'Спам', 'on' => false]],
                ],
                'v2' => [
                    'label' => 'Автоматизирана поредица от писма',
                    'steps' => [
                        ['day' => 'Ден 1', 'text' => 'Първо персонализирано писмо'],
                        ['day' => 'Ден 4', 'text' => 'Кратко напомняне с полезен казус'],
                        ['day' => 'Ден 9', 'text' => 'Финален въпрос за интерес'],
                        ['day' => 'Резултат', 'text' => 'Входящ отговор и насрочена среща в календара', 'result' => true],
                    ],
                ],
            ],
        ],
        'support' => [
            'blog_category' => 'poddrazhka-i-sigurnost',
            'slug' => 'poddrazhka-i-hosting', 'icon' => 'shield-halved', 'menu' => 'Поддръжка и хостинг',
            'title' => 'Поддръжка, хостинг и мониторинг',
            'seo_title' => 'Поддръжка на сайт, хостинг, мониторинг | Creatium Lab',
            'seo_description' => 'Мониторинг 24/7, ежедневни архиви, защита и бърза реакция. Хостинг, домейн и промени по сайта в един месечен абонамент.',
            'lead' => 'Сайтът ви работи всеки ден, а ние се грижим за него. Вие не мислите за техниката.',
            'g_what' => 'Поемаме хостинга, сигурността и промените по сайта, за да работи без прекъсване, докато вие се занимавате с бизнеса.',
            'problems' => ['Сайтът пада и разбирате от клиент', 'Изтекъл домейн или сертификат', 'Някой трябва да смени цените, а няма кой'],
            'includes' => [
                'Мониторинг 24/7 и бърза реакция при срив',
                'Ежедневни архиви (backups)',
                'Защита от атаки и спам',
                'Обновления и поддръжка на скоростта',
                'Хостинг, домейн и SSL сертификат',
                'Промени по цени, оферти и текстове',
            ],
            'result' => 'Спокойствие. Сайтът е бърз, защитен и актуален, а вие имате на кого да се обадите.',
            'package' => 0,
            'faq' => [
                ['Поддържате ли сайтове, които не сте правили вие?', 'Да, след кратък преглед. Ако има проблеми, ги казваме открито преди да поемем сайта.'],
                ['Колко бързо реагирате?', 'При срив започваме веднага щом мониторингът сигнализира. При промени по съдържанието обикновено до 1 или 2 работни дни.'],
                ['Какво е включено в месечната цена?', 'Мониторинг, архиви, обновления и регулярни промени по съдържанието. Точният обхват е в пакета.'],
            ],
            'g_direction' => 'website',
            'g_hero_title' => 'Спокойствието, че сайтът ви е бърз, защитен и винаги в перфектна форма',
            'g_hero_text' => 'Сайтът не е еднократна покупка, а жив организъм. Без редовна техническа грижа той се забавя, остарява и става уязвим за атаки. Ние поемаме изцяло сървърната инфраструктура, сигурността и актуализациите, за да можете вие да се фокусирате изцяло върху развитието на бизнеса си.',
            'g_button' => 'Осигурете защита за сайта си',
            'g_problems_title' => 'Цената на техническото бездействие',
            'g_problems' => [
                ['title' => 'Всяка секунда забавяне убива конверсиите', 'text' => 'Споделените хостинги с хиляди наблъскани сайтове на един сървър задушават скоростта ви. Осигуряваме бърза облачна среда за мигновено зареждане.'],
                ['title' => 'Непрекъсната защита и резервни копия', 'text' => 'Поддържаме системата ви актуална и правим ежедневни резервни копия на отделен сървър, за да са защитени данните ви при всякакви обстоятелства.'],
                ['title' => 'Екип на разположение, когато имате нужда от промяна', 'text' => 'Когато пускате нова промоция или сменяте цени, изпращате ни информацията и ние я публикуваме обикновено в рамките на деня.'],
            ],
            'g_faq' => [
                ['q' => 'Можете ли да поемете поддръжката на сайт, който е изграден от друга фирма?', 'a' => 'Да. Започваме с пълен технически преглед, отстраняваме скритите грешки и прехвърляме сайта на нашите сървъри без нито минута прекъсване.'],
                ['q' => 'Как подаваме заявки за промени по сайта?', 'a' => 'По най-удобния за вас начин по имейл или директно в общ чат с нашия екип, без сложни тикет системи.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Контролен панел за сигурност на сайта',
                    'tiles' => [
                        ['value' => '99.99%', 'name' => 'Uptime', 'note' => 'Непрекъсната работа'],
                        ['value' => 'Преди 2 часа', 'name' => 'Последен бекъп', 'note' => ''],
                        ['value' => 'Активна', 'name' => 'SSL защита', 'note' => ''],
                        ['value' => '0.4 секунди', 'name' => 'Скорост на сървъра', 'note' => ''],
                    ],
                ],
                'v2' => [
                    'label' => 'Кръгов цикъл на ежедневната грижа',
                    'steps' => [
                        ['title' => 'Денонощен мониторинг', 'text' => 'На всеки 5 минути'],
                        ['title' => 'Автоматичен дневен бекъп', 'text' => 'На външен сървър'],
                        ['title' => 'Актуализация на защитите', 'text' => ''],
                        ['title' => 'Бърза реакция', 'text' => 'При заявки за промени'],
                    ],
                ],
            ],
        ],
        'shopping' => [
            'blog_category' => 'onlayn-targoviya',
            'slug' => 'podgotovka-za-google-shopping', 'icon' => 'bag-shopping', 'menu' => 'Google Shopping',
            'title' => 'Подготовка на онлайн магазина за Google Shopping',
            'seo_title' => 'Готовност за Google Shopping в България | Creatium Lab',
            'seo_description' => 'Подготвяме магазина ви за Google Shopping в България, с фийд, Merchant Center, политики и измерване, за да сте готови в деня на старта.',
            'lead' => 'Google Shopping се очаква в България, но официална дата няма. Печелят магазините, които в деня на старта вече имат готови данни. Подготвяме вашите.',
            'g_what' => 'Подготвяме продуктите, цените и данните на магазина ви за Google Shopping, за да не започвате от нулата в деня на старта в България.',
            'problems' => [
                'Не знаете какво проверява Google в магазина ви. Без ясни контакти и политики акаунтът може да бъде спрян',
                'Данните за продуктите са непълни или се различават на сайта и в другите места',
                'Снимките са малки или по една на продукт, а заглавията са кратки и общи',
            ],
            'includes' => [
                'Фийд с продуктите със заглавия от 70 до 100 знака (марка, тип, модел, материал), описания, GTIN, наличност и цена, обновяван поне веднъж дневно',
                'Настройка на Merchant Center, потвърждаване и свързване на сайта',
                'Страници, които Google проверява „като купувач“, като контакти, данни за фирмата, доставка, връщане, цени и плащане и HTTPS',
                'Данни, които съвпадат едно към едно в Merchant Center и на сайта, като име, адрес, телефон, доставка и връщане',
                'Снимки поне 500×500 px (изискване от 31.01.2027) и 5 или повече на продукт',
                'Структурирани данни за продуктите на сайта',
                'Измерване на покупките в GA4',
                'Списък с липсите и ред, в който да се оправят',
            ],
            'result' => 'Магазин с готов фийд, ясни политики и работещо измерване, който не започва от нулата в деня, в който Google пусне Shopping за България.',
            'package' => null,
            'note' => 'Цената не е в готов пакет. Определяме я след кратък преглед на магазина. Първата част от списъка ще видите безплатно в проверката на сайта.',
            'faq' => [
                ['Кога идва Google Shopping в България?', 'Google обяви Shopping за 15 европейски пазара през март 2026, сред тях и България. През юли България е в документацията му, а през август изчезва от списъка. Очаква се да стартира през първото или второто тримесечие на 2027, но официална дата няма. Безплатните обяви и Shopping рекламите още не са налични за България.'],
                ['Трябва ли да чакам старта?', 'Не. Повечето неща помагат и днес. Това са ясни контакти, доставка и връщане, подредени данни за продуктите и измерване на покупките. Първи печелят магазините, които имат готови данни в деня на старта.'],
                ['Какво ако магазинът ми не е на WooCommerce или Shopify?', 'Фийдът се прави от данните за продуктите, а те има във всеки магазин. Как точно ги вземаме (готово разширение, експорт или файл), зависи от системата. Затова започваме с кратък преглед на магазина.'],
                ['Какво проверява Google в сайта?', 'Гледа го като купувач. Проверява дали има контакти, данни за фирмата, доставка, връщане, цени и плащане и дали сайтът работи по HTTPS. Данните в Merchant Center трябва да съвпадат със сайта. Без ясни контакти и политики акаунтът може да бъде спрян.'],
                ['Колко струва подготовката?', 'Цената зависи от броя продукти и от състоянието на магазина, затова не е в готов пакет. Казваме я след кратък преглед и разговор с вас.'],
            ],
            'g_direction' => 'ads',
            'g_hero_title' => 'Превърнете продуктовия си каталог в предвидима машина за онлайн продажби',
            'g_hero_text' => 'В електронната търговия печели този, който покаже правилния продукт на правилната цена в точния момент на търсене. Настройваме и управляваме Google Shopping кампании, които поставят артикулите ви със снимка и цена директно пред купувачите, готови да завършат поръчка.',
            'g_button' => 'Увеличете продажбите на магазина си',
            'g_problems_title' => 'Защо много онлайн магазини губят пари в Google Ads',
            'g_problems' => [
                ['title' => 'Купувачът вижда офертата ви преди да платите за клик', 'text' => 'Потребителят вижда снимката и цената още в резултатите. Когато кликне, той вече е приел цената ви и е много по-близо до покупка.'],
                ['title' => 'Продуктовият фийд е истинският двигател на кампанията', 'text' => 'Google взима информация от данните на вашите продукти. Когато заглавията и категориите са структурирани професионално, алгоритъмът показва стоките ви точно пред купувачите.'],
                ['title' => 'Управление според печалбата, а не според оборота', 'text' => 'Сегментираме кампаниите ви така, че рекламният бюджет да отива към най-печелившите ви артикули и бестселъри.'],
            ],
            'g_process_title' => 'Как оптимизираме вашите Shopping кампании',
            'g_process' => [
                ['title' => 'Технически одит на Google Merchant Center', 'text' => 'Отстраняваме всички грешки, които спират продуктите ви от показване, и синхронизираме наличностите в реално време.'],
                ['title' => 'Дълбока оптимизация на продуктовия фийд', 'text' => 'Пренаписваме продуктовите заглавия така, че да съдържат ключовите характеристики (марка, модел, размер, цвят).'],
                ['title' => 'Умно структуриране и бюджетиране', 'text' => 'Разделяме каталога по категории, сезонност и марж на печалба.'],
                ['title' => 'Прецизно измерване на възвръщаемостта (ROAS)', 'text' => 'Настройваме Google Tag Manager и Google Analytics 4 така, че да виждате колко приходи носи всяко вложено евро.'],
            ],
            'g_faq' => [
                ['q' => 'Колко голям трябва да е каталогът ни, за да стартираме Google Shopping?', 'a' => 'Можете да постигнете отлични резултати дори с двадесет или тридесет продукта, стига те да имат конкурентно предимство и коректни цени.'],
                ['q' => 'Какво се случва, ако вече имаме пуснати кампании, които не носят печалба?', 'a' => 'Правим одит на текущия акаунт и продуктовия фийд, откриваме къде изтича бюджетът и преструктурираме кампаниите с фокус върху реалната възвръщаемост.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Продуктова карта в Google със снимка, цена, оценка и безплатна доставка',
                    'query' => 'мъжки туристически обувки',
                    'title' => 'Мъжки кожени туристически обувки',
                    'price' => '€89',
                    'shipping' => 'Безплатна доставка',
                    'callouts' => ['Студийна снимка', 'Ясна цена', 'Оценка със звезди', 'Етикет за доставка'],
                ],
                'v2' => [
                    'label' => 'Продуктов фийд преди и след оптимизация',
                    'before' => ['tag' => 'Преди оптимизация', 'name' => 'Неоптимизирано заглавие', 'quote' => 'Мъжки обувки модел 402', 'items' => []],
                    'after' => ['tag' => 'След оптимизация', 'name' => 'Оптимизирано заглавие', 'quote' => 'Мъжки кожени туристически обувки водоустойчиви размер 43', 'items' => ['Добавени GTIN', 'Добавена категория'], 'result' => 'До 3 пъти повече показвания'],
                ],
            ],
        ],
        'software' => [
            'blog_category' => 'sajtove',
            'slug' => 'razrabotka-na-softuer', 'icon' => 'cogs', 'menu' => 'Разработка на софтуер',
            'title' => 'Софтуер по поръчка за вашия бизнес',
            'seo_title' => 'Разработка на софтуер по поръчка | Creatium Lab',
            'seo_description' => 'Уеб приложения, вътрешни системи, интеграции и автоматизации по ваши нужди. Цена по оферта след разговор за обхвата.',
            'lead' => 'Изграждаме уеб приложения, вътрешни системи и интеграции, когато готовите програми не пасват на начина, по който работите.',
            'g_what' => 'Разработваме софтуер по поръчка за процесите на бизнеса ви, от вътрешна система до връзка между платформите, които вече ползвате.',
            'g_only' => true,
            'problems' => ['Пренасяте данни ръчно между таблици и различни програми', 'Готовият софтуер не пасва на начина, по който работите', 'Системите ви не си говорят и губите време за повтарящи се задачи'],
            'includes' => [
                'Уеб приложения по поръчка',
                'Вътрешни системи и CRM за вашия процес',
                'Интеграции с платформи за плащане, резервации, счетоводство и маркетинг',
                'Автоматизации на повтарящи се задачи',
                'API и връзки между вашите системи',
                'Ясно описание на обхвата и срока преди да започнем',
            ],
            'result' => 'Софтуер, който подрежда процесите ви и ви спестява ръчна работа.',
            'package' => null,
            'note' => 'Цената не е в готов пакет. Определяме я след разговор за вашите нужди и ясно описание на обхвата.',
            'faq' => [
                ['Какъв софтуер можете да разработите?', 'Уеб приложения, вътрешни системи и CRM, портали за клиенти, автоматизации и интеграции с външни платформи. Започваме от задачата, която искате да реши.'],
                ['Колко струва и колко време отнема?', 'Зависи от обхвата, затова няма готова цена. След разговор и кратко описание на нуждите ви получавате оферта с цена и срок.'],
                ['Свързвате ли системи, които вече използваме?', 'Да, когато платформата има отворен интерфейс. Преглеждаме какво позволява и ви казваме честно какво е възможно.'],
                ['Чии са кодът и достъпите?', 'Системите, данните и акаунтите, които създаваме заедно, са ваша собственост от първия ден.'],
            ],
            'g_direction' => 'software',
            'g_hero_title' => 'Персонализиран софтуер, изграден точно по логиката на вашия бизнес',
            'g_hero_text' => 'Когато компанията ви расте, готовите софтуерни платформи започват да ви тежат. Принудени сте да нагаждате работата на екипа си към ограниченията на чужда система и да плащате за функции, които не ползвате. Създаваме уеб приложения, вътрешни системи и автоматизации, които работят точно така, както работи вашият бизнес.',
            'g_button' => 'Обсъдете софтуерен проект',
            'g_problems_title' => 'Кога готовият софтуер се превръща в спирачка за развитието ви',
            'g_problems' => [
                ['title' => 'Системата следва вашия процес, а не обратното', 'text' => 'Изграждаме интерфейс и логика, съобразени на сто процента с начина, по който вашият екип приема поръчки и обслужва клиенти.'],
                ['title' => 'Край на ръчното копиране и човешките грешки', 'text' => 'Когато един клиент направи заявка, информацията автоматично отива в склада, в счетоводството и при куриера, без някой да я преписва от екселски таблици.'],
                ['title' => 'Пълна собственост и контрол върху данните', 'text' => 'Не зависите от едностранни промени в цените на външни платформи. Вие притежавате кода, базите данни и свободата да надграждате системата.'],
            ],
            'g_process_title' => 'Как превръщаме сложните процеси в лесен софтуер',
            'g_process' => [
                ['title' => 'Бизнес анализ и техническа архитектура', 'text' => 'Картографираме всеки работен процес, потребителските роли и правата на достъп. Получавате ясна спецификация и предвидим бюджет.'],
                ['title' => 'Интерактивен прототип', 'text' => 'Визуализираме екраните и логиката на работа, за да можете вие и екипът ви да тествате потока от действия още преди старта на разработката.'],
                ['title' => 'Модулна разработка с редовни демонстрации', 'text' => 'На всеки две седмици ви показваме реално работещи модули, за да имате пълен поглед върху напредъка.'],
                ['title' => 'Внедряване, миграция и поддръжка', 'text' => 'Прехвърляме сигурно съществуващите ви данни, пускаме системата в защитена среда и обучаваме екипа ви.'],
            ],
            'g_faq' => [
                ['q' => 'Кой притежава авторските права върху разработения софтуер?', 'a' => 'След финализиране на проекта вие получавате пълните права и достъп до целия изходен код и техническа документация.'],
                ['q' => 'Може ли системата да се разширява след година или две?', 'a' => 'Да. Проектираме софтуера с модулна архитектура, което позволява лесно добавяне на нови функционалности с растежа на фирмата ви.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Единна бизнес екосистема с централно ядро и четири модула',
                    'core' => 'Вашата персонализирана система',
                    'modules' => [['name' => 'Онлайн магазин и сайт'], ['name' => 'Склад и наличности'], ['name' => 'Счетоводство и фактури'], ['name' => 'Куриерски системи']],
                ],
                'v2' => [
                    'label' => 'Оперативна ефективност преди и след автоматизация',
                    'before' => ['tag' => 'Преди автоматизация', 'name' => 'Хаотичен поток', 'fig' => 'chaos', 'items' => ['Ръчно прехвърляне на данни между 4 програми', 'Висок риск от грешки']],
                    'after' => ['tag' => 'След автоматизация', 'name' => 'Единен поток', 'fig' => 'flow', 'big' => '80%', 'sub' => 'спестено административно време', 'items' => ['Изчистен единен поток']],
                ],
            ],
        ],
        'ai_agents' => [
            'blog_category' => 'google-i-ai-tarsene',
            'slug' => 'ai-agenti', 'icon' => 'robot', 'menu' => 'AI агенти',
            'title' => 'AI агенти, които поемат оперативната работа',
            'seo_title' => 'AI агенти за вашия бизнес | Creatium Lab',
            'seo_description' => 'AI агенти, свързани с вашия CRM, календар и имейл. Поемат рутинната работа и обслужването. Цена по оферта след разговор.',
            'lead' => 'Проектираме и внедряваме AI агенти, които не само отговарят на въпроси, а завършват цели работни процеси.',
            'g_what' => 'Изграждаме AI агенти, които обслужват клиентите ви и вършат повтарящата се работа, свързани с вашите системи.',
            'g_only' => true,
            'problems' => ['Запитванията вечер и през уикенда остават без отговор до следващия работен ден', 'Повтарящите се задачи отнемат часове на екипа всяка седмица', 'Информацията се прехвърля на ръка между CRM, календар и имейл'],
            'includes' => [
                'Анализ на процесите и тесните места',
                'Агент, свързан с вашия CRM, календар и имейл',
                'Обучение върху вашите данни, тон на комуникация и правила',
                'Ясни граници на достъп и прехвърляне към човек при критични решения',
                'Тестване в реална среда и прецизиране',
                'Ясно описание на обхвата и срока преди да започнем',
            ],
            'result' => 'Агент, който поема рутинната работа и обслужването, а екипът ви се занимава с това, което изисква човек.',
            'package' => null,
            'note' => 'Цената не е в готов пакет. Определяме я след разговор за вашите процеси и ясно описание на обхвата.',
            'faq' => [
                ['Каква е разликата между обикновен чатбот и AI агент?', 'Чатботът само води разговор. AI агентът разбира контекста, взима решения и има достъп до вашите софтуерни инструменти, за да извършва реални действия.'],
                ['Безопасни ли са фирмените ни данни при работа с AI агенти?', 'Да. Изграждаме архитектурата със строги права на достъп и изолирана среда, така че вашата вътрешна информация не се използва за обучение на публични модели.'],
            ],
            'g_direction' => 'software',
            'g_hero_title' => 'Автономни AI агенти, които поемат оперативната работа и обслужват клиентите ви денонощно',
            'g_hero_text' => 'Обикновените чатботове само отговарят на заучени въпроси. Истинските AI агенти взимат контекстуални решения, свързват се директно с вашия CRM, календар и имейл и завършват цели работни процеси самостоятелно. Проектираме и внедряваме интелигентни агенти за компании в България и чужбина, които спестяват десетки часове ръчен труд всяка седмица.',
            'g_button' => 'Обсъдете внедряване на AI агент',
            'g_problems_title' => 'Защо ръчните процеси и бавната реакция ви струват пропуснати сделки',
            'g_problems' => [
                ['title' => 'Забавеният отговор убива интереса на купувача', 'text' => 'Когато потенциален клиент изпрати запитване вечерта или през уикенда и получи отговор едва след два дни, той вече е подписал с конкурент.'],
                ['title' => 'Човешкият фактор води до грешки и пропуснати стъпки', 'text' => 'Интелигентният агент следва зададените бизнес правила с еднаква прецизност при първата и при хилядната задача.'],
                ['title' => 'Истинската автоматизация изисква действие, не просто разговор', 'text' => 'Нужна ви е система, която чете фактури, проверява статуси на поръчки и актуализира клиентски досиета в реално време.'],
                ['title' => 'Мащабиране на обема без раздуване на екипа', 'text' => 'AI агентите поемат десетократно по-голям обем от запитвания и вътрешни операции, без да се налага спешно да наемате нов административен персонал.'],
            ],
            'g_process_title' => 'Как изграждаме и внедряваме AI агенти във вашата компания',
            'g_process' => [
                ['title' => 'Анализ на процесите и тесните места', 'text' => 'Откриваме повтарящите се задачи, които гълтат най-много време и носят най-голям риск от забавяне.'],
                ['title' => 'Архитектура и интеграция със системите ви', 'text' => 'Свързваме агента сигурно с вашите вътрешни документи, CRM софтуер, имейл и календар, като задаваме ясни граници на достъп.'],
                ['title' => 'Обучение върху вашите реални данни и правила', 'text' => 'Захранваме системата с вашия тон на комуникация и ценови политики, като залагаме правило критичните решения да се прехвърлят към човек от екипа ви.'],
                ['title' => 'Тестване в реална среда и оптимизация', 'text' => 'Наблюдаваме поведението на агента при реални казуси и прецизираме логиката му за максимална точност.'],
            ],
            'g_faq' => [
                ['q' => 'Каква е разликата между обикновен чатбот и AI агент?', 'a' => 'Чатботът само води разговор. AI агентът разбира контекста, взима решения и има достъп до вашите софтуерни инструменти, за да извършва реални действия.'],
                ['q' => 'Безопасни ли са фирмените ни данни при работа с AI агенти?', 'a' => 'Да. Изграждаме архитектурата със строги права на достъп и изолирана среда, така че вашата вътрешна информация не се използва за обучение на публични модели.'],
            ],
            'g_vis' => [
                'hero' => [
                    'label' => 'Чатбот срещу AI агент',
                    'bot' => ['name' => 'Стандартен чатбот', 'steps' => ['Въпрос от клиент', 'Готов текстов отговор']],
                    'agent' => ['name' => 'Автономен AI агент', 'steps' => ['Запитване от клиент', 'Проверка на наличност в базата данни', 'Запазване на час в календара', 'Запис в CRM', 'Изпращане на имейл потвърждение']],
                ],
                'v2' => [
                    'label' => 'Карта на приложенията на AI агента в компанията',
                    'core' => 'AI Ядро на компанията',
                    'modules' => [
                        ['name' => 'Продажби', 'note' => 'Квалификация и срещи'],
                        ['name' => 'Поддръжка', 'note' => 'Детайлни отговори 24/7'],
                        ['name' => 'Счетоводство', 'note' => 'Обработка на фактури'],
                        ['name' => 'Вътрешен екип', 'note' => 'Бърз достъп до фирмени наръчници'],
                    ],
                ],
            ],
        ],
    ],

    // „Работим с водещите платформи“: the moving strip of platform names on the service pages and /uslugi (design G only). Plain text wordmarks, no logos.
    // The names are the same in every language, so there is no English copy of this list.
    'platforms' => [
        'Google Ads', 'Google Analytics 4', 'Google Tag Manager', 'Google Business Profile', 'Google Merchant Center', 'Search Console',
        'Meta Ads', 'TikTok Ads', 'LinkedIn', 'Brevo', 'Mailchimp', 'Klaviyo', 'Zapier', 'Make', 'n8n', 'Stripe', 'myPOS',
        'Shopify', 'WooCommerce', 'WordPress', 'Laravel', 'Cloudflare', 'ChatGPT', 'Claude', 'Gemini',
    ],

    // Страници „Изработка на сайт за …“ (/izrabotka-na-sait-za-{slug}), само на български: за търсения като
    // „изработка на сайт за ресторант“. Всяка взима проблемите, решенията, пакета и въпросите от сайта за бранша
    // (demo = slug в 'demos') и добавя свой текст: lead под заглавието и must_have = какво трябва да има сайтът.
    // Страници за реални проекти (SEO фаза 1, 21.12.2026): /proekti/{slug}. Само публични факти за сайта и това, което екипът е потвърдил.
    // Без измислени резултати, клиенти, оборот или отзиви. `results` е празен, докато няма реално измерено число (тогава блокът не се показва).
    // `match` е домейнът на сайта: по него страницата намира публичния проект (снимки, описание) без да чете нищо друго от него.
    'case_studies' => [
        'pokrivi-burgas' => [
            'match' => 'pokrivi-burgas.eu',
            'name' => 'Pokrivi Burgas',
            'url' => 'https://pokrivi-burgas.eu',
            'image' => 'images/projects/pokrivi-burgas-2026-12-960.webp',
            'industry_page' => 'stroitelna-firma',
            'services' => ['website', 'seo', 'support'],
            'seo_title' => 'Pokrivi Burgas, сайт за покривна фирма в Бургас',
            'seo_description' => 'Как направихме сайта на покривна фирма в Бургас с форма за оглед със снимка, галерия от обекти и страници за всяка услуга.',
            'title' => 'Pokrivi Burgas, сайт за покривна фирма в Бургас',
            'lead' => 'Сайт на фирма за ремонт на покриви, който показва реалните обекти, обяснява как протича работата и приема заявка за оглед със снимка.',
            'facts' => [['Бизнес', 'Покривни услуги'], ['Град', 'Бургас и региона'], ['Сайт', 'pokrivi-burgas.eu']],
            'task_title' => 'Какво трябваше да прави сайтът',
            'task' => [
                'Клиентът на покривна фирма плаща голяма сума и иска да види реални обекти, преди да се обади. Затова сайтът трябваше да показва завършените работи, да обяснява всяка услуга отделно и да улеснява първата стъпка, заявката за оглед.',
                'Хората търсят конкретния си проблем, например смяна на керемиди, хидроизолация или улуци, и то заедно с града. Сайтът трябваше да има отговор за всяка от тези нужди.',
            ],
            'features_title' => 'Какво включва сайтът',
            'features' => [
                ['Седем основни услуги', 'Смяна и пренареждане на керемиди, покривни конструкции, хидроизолация, метални покриви, улуци, веранди и навеси и дървени беседки. Всяка услуга има своя страница.'],
                ['Галерия „Наши обекти“', 'Снимки на завършени работи по вид услуга, подредени така, че посетителят да види какво се прави и как изглежда резултатът.'],
                ['Форма за оглед със снимка', 'Посетителят описва проблема и прикачва снимка на покрива. Фирмата получава заявката автоматично по имейл и отива на оглед подготвена.'],
                ['Ясен процес „От обаждането до готовия покрив“', 'Четири стъпки, които показват какво следва след първия контакт и кога.'],
                ['Бутони за връзка на телефон', 'Обаждането е на едно докосване от всяка страница, защото повечето заявки идват от телефон.'],
                ['Страница за Бургас и региона', 'Раздел „Ремонт на покриви в Бургас и региона“ и въпроси и отговори, които отговарят на най-честите питания.'],
                ['Структурирани данни и проследяване', 'Данни за покривна фирма, които помагат на Google да разбере бизнеса, и Google Tag Manager с Google Analytics 4 за наблюдение на посещенията и заявките.'],
            ],
            'path_title' => 'Как посетителят стига до запитване',
            'path' => [
                ['Намира сайта', 'Търси проблема си в Google, например ремонт на покрив в Бургас, и влиза в страницата на услугата.'],
                ['Вижда доказателства', 'Разглежда обектите в галерията и прочита как протича работата.'],
                ['Изпраща заявка за оглед', 'Попълва формата и прикачва снимка, или се обажда с един бутон от телефона.'],
                ['Фирмата получава известие', 'Заявката пристига автоматично по имейл със снимката и данните за връзка.'],
            ],
            'tech_title' => 'Какво е използвано',
            'tech' => ['Отделни страници за услуги', 'Форма със снимка и автоматични имейл известия', 'Структурирани данни за покривна фирма', 'Google Tag Manager и Google Analytics 4'],
            'results' => [],
            'results_title' => 'Резултати',
            'note' => 'Не публикуваме числа, които не сме измерили. Когато има реално измерим резултат от сайта, ще го добавим тук.',
            'related_title' => 'Свързани услуги',
            'cta_title' => 'Искате подобен сайт за вашата фирма?',
            'cta_text' => 'Разкажете ни какво работите и в кой град. Ще ви кажем какво трябва да има сайтът ви и колко струва.',
            'cta_button' => 'Поискайте оферта',
        ],
        'lasepro' => [
            'match' => 'lasepro.bg',
            'name' => 'LasePro',
            'url' => 'https://lasepro.bg',
            'image' => 'images/projects/lasepro-960.webp',
            'industry_page' => null,
            'services' => ['website', 'seo', 'support'],
            'seo_title' => 'LasePro, сайт за лазерно почистване във Варна',
            'seo_description' => 'Как направихме сайта на фирма за лазерно почистване във Варна, на български и английски, с избрани работи и бутони за връзка.',
            'title' => 'LasePro, сайт за лазерно почистване във Варна',
            'lead' => 'Сайт на фирма за лазерно почистване, който обяснява какво се почиства, показва разликата преди и след и дава връзка с един бутон.',
            'facts' => [['Бизнес', 'Лазерно почистване'], ['Град', 'Варна'], ['Сайт', 'lasepro.bg']],
            'task_title' => 'Какво трябваше да прави сайтът',
            'task' => [
                'Лазерното почистване е услуга, която много хора още не познават. Сайтът трябваше да обясни просто какво се почиства, с какво е различно от химията и пясъкоструенето и да покаже реални резултати.',
                'Клиентите идват от различни среди, от собственици на коли и метални конструкции до такива, които почистват фасади, паметници и дърво. Сайтът трябваше да ги насочи към подходящия вид почистване.',
            ],
            'features_title' => 'Какво включва сайтът',
            'features' => [
                ['Пет вида почистване', 'Ръжда и метал, графити, камък и фасади, надгробни паметници и дърво. Всеки вид е описан отделно, за да се разпознае клиентът.'],
                ['„Вижте разликата“', 'Раздел със сравнение преди и след, защото разликата се вижда по-добре, отколкото се обяснява.'],
                ['„Избрани работи“', 'Подбрани реални примери, които показват какво е свършено и върху какво.'],
                ['Партньори и въпроси', 'Раздел с партньорите на фирмата и често задавани въпроси за метода, безопасността и подготовката.'],
                ['Връзка по телефон, WhatsApp и Viber', 'Бутоните са във всяка страница, защото хората искат бърз отговор и често пращат снимка на повърхността.'],
                ['Български и английски език', 'Сайтът е на два езика и е полезен и за чуждестранни клиенти във Варна и региона.'],
                ['Структурирани данни', 'Данни за фирмата, услугите и каталога с услуги, които помагат на търсачките да разберат за какво е сайтът.'],
            ],
            'path_title' => 'Как посетителят стига до запитване',
            'path' => [
                ['Търси решение на проблем', 'Например как се маха ръжда или графити, и стига до страницата за съответния вид почистване.'],
                ['Вижда разликата', 'Разглежда избраните работи и сравненията преди и след.'],
                ['Пише или се обажда', 'С един бутон отваря обаждане, WhatsApp или Viber и праща снимка на повърхността.'],
            ],
            'tech_title' => 'Какво е използвано',
            'tech' => ['Страници за всеки вид почистване', 'Две езикови версии', 'Бутони за телефон, WhatsApp и Viber', 'Структурирани данни за фирмата и услугите'],
            'results' => [],
            'results_title' => 'Резултати',
            'note' => 'Не публикуваме числа, които не сме измерили. Когато има реално измерим резултат от сайта, ще го добавим тук.',
            'related_title' => 'Свързани услуги',
            'cta_title' => 'Искате подобен сайт за вашата фирма?',
            'cta_text' => 'Разкажете ни какво работите и кои са клиентите ви. Ще ви кажем какво трябва да има сайтът ви и колко струва.',
            'cta_button' => 'Поискайте оферта',
        ],
    ],

    'industry_pages' => [
        'restorant' => [
            'blog_category' => 'sajtove',
            'demo' => 'restorant', 'menu' => 'Ресторант',
            'title' => 'Изработка на сайт за ресторант',
            'seo_title' => 'Изработка на сайт за ресторант с меню и резервации',
            'seo_description' => 'Сайт за ресторант или кафе с меню, което се чете на телефон, заявка за маса и работно време като в Google. Вижте сайта и цената.',
            'lead' => 'Гостите ви търсят от телефона. Искат менюто, свободна маса и работното време. Правим сайт, в който ги намират за секунди, и профил в Google, за да ви открият, когато търсят ресторант наблизо.',
            'must_have_title' => 'Какво трябва да има сайтът на ресторант',
            'must_have' => [
                ['Менюто като текст, не като снимка', 'Google и AI асистентите четат текст. Меню в PDF или снимка не излиза в търсенето и се чете трудно на телефон.'],
                ['Телефон и заявка за маса най-горе', 'Гостът решава за секунди. Ако трябва да търси как да резервира, звъни на съседния ресторант.'],
                ['Работно време и адрес с карта', 'Еднакви на сайта и в Google профила, включително почивните и празничните дни.'],
                ['Истински снимки на храната и залата', 'Снимките от телефона на гост в Google са първото, което хората виждат. По-добре да видят вашите.'],
                ['Бързо зареждане на телефон', 'Повечето хора търсят ресторант от телефона, често навън и с бавен интернет.'],
            ],
        ],
        'kozmetichen-salon' => [
            'blog_category' => 'sajtove',
            'demo' => 'salon', 'menu' => 'Козметичен салон',
            'title' => 'Изработка на сайт за козметичен салон',
            'seo_title' => 'Изработка на сайт за фризьорски и козметичен салон',
            'seo_description' => 'Сайт за козметичен или фризьорски салон с услуги и цени, форма за записване на час и снимки на екипа. Вижте сайта и цената.',
            'lead' => 'Клиентките искат да видят услугите, цените и свободен час, без да пишат съобщения. Правим сайт, който отговаря на тези въпроси вместо вас, и ви показва в Google, когато търсят салон във вашия квартал.',
            'must_have_title' => 'Какво трябва да има сайтът на козметичен салон',
            'must_have' => [
                ['Всички услуги с цени', 'Цена или поне „от … €“ до всяка процедура. Без цени много хора не питат, а отиват в салона, който ги показва.'],
                ['Форма за записване на час', 'Клиентката избира процедура и удобен ден, а вие потвърждавате, когато имате минута между две процедури.'],
                ['Снимки на салона, екипа и работата', 'Хората искат да видят къде отиват и при кого, преди да си запишат час.'],
                ['Връзка с Instagram и Google профила', 'Социалните мрежи показват работата ви, а сайтът и Google профилът ви правят видими при търсене.'],
                ['Цени и промоции, които сменяте сами', 'Сменяте цените и сезонните оферти от админ панела, без да чакате никого.'],
            ],
        ],
        'zabolekar' => [
            'blog_category' => 'sajtove',
            'demo' => 'dentalen-centar', 'menu' => 'Зъболекар',
            'title' => 'Изработка на сайт за зъболекар',
            'seo_title' => 'Изработка на сайт за зъболекар и дентален кабинет',
            'seo_description' => 'Сайт за дентален кабинет с екипа, услугите и ориентировъчни цени, форма за преглед и работа по видимостта в Google всеки месец.',
            'lead' => 'Преди да се обади, пациентът иска да знае кой ще го лекува, колко ще струва и къде сте. Правим спокоен сайт, който отговаря на тези въпроси, и работим всеки месец, за да ви намират, когато търсят зъболекар в града ви.',
            'must_have_title' => 'Какво трябва да има сайтът на дентален кабинет',
            'must_have' => [
                ['Лекарите с лица и имена', 'Снимка и кратко представяне на всеки лекар. Пациентът идва по-спокоен при човек, когото вече е видял.'],
                ['Услуги с ориентировъчни цени', 'Какво включва всяка процедура и от какво зависи цената. Това е първият въпрос на почти всеки пациент.'],
                ['Заявка за преглед без обаждане', 'Пациентът оставя телефон и удобно време, а вие се обаждате след приема, вместо да вдигате по време на работа.'],
                ['Адрес, паркиране и работно време', 'Как се стига до кабинета, къде се паркира и кога работите, на едно място и еднакво с Google.'],
                ['Отделна страница за основните услуги', 'Импланти, избелване, детска стоматология. Хората търсят конкретната услуга, не просто „зъболекар“.'],
            ],
        ],
        'avtoservis' => [
            'blog_category' => 'sajtove',
            'demo' => 'avtoservis', 'menu' => 'Автосервиз',
            'title' => 'Изработка на сайт за автосервиз',
            'seo_title' => 'Изработка на сайт за автосервиз и гуми | Creatium Lab',
            'seo_description' => 'Сайт за автосервиз с голям бутон за обаждане, цени за честите ремонти и бързо запитване с марка и модел. Вижте сайта и цената.',
            'lead' => 'Когато колата спре, шофьорът звъни на първия сервиз, който излезе на телефона му. Правим сайт, от който ви се обаждат с един клик, и ви показваме в Google и Google Maps, когато търсят сервиз наблизо.',
            'must_have_title' => 'Какво трябва да има сайтът на автосервиз',
            'must_have' => [
                ['Бутон за обаждане на всеки екран', 'На телефон бутонът е най-горе и не изчезва при скролиране.'],
                ['Ориентировъчни цени', 'Диагностика, смяна на масло, гуми, спирачки, поне с цена „от … €“. Така клиентът знае какво го чака.'],
                ['Марките и ремонтите, които правите', 'Ако сте специализирани за определени марки или ремонти, това трябва да се вижда веднага.'],
                ['Адрес с карта и работно време', 'Включително събота и как се стига до сервиза.'],
                ['Запитване в три полета', 'Марка, модел и проблем. Клиентът го изпраща за минута, а вие се обаждате с оферта.'],
            ],
        ],
        'stroitelna-firma' => [
            'blog_category' => 'sajtove',
            'demo' => 'pokrivi', 'menu' => 'Строителна фирма',
            'title' => 'Изработка на сайт за строителна фирма',
            'seo_title' => 'Изработка на сайт за строителна фирма и покриви',
            'seo_description' => 'Сайт за строителна или ремонтна фирма с галерия от обекти, ясен процес и форма за оглед със снимка. Видимост в Google по градове.',
            'lead' => 'Клиентът ще плати хиляди евро и иска доказателства, преди да ви се обади. Правим сайт, който показва реалните ви обекти и как работите, и страници за градовете, в които работите, за да ви намират там.',
            'must_have_title' => 'Какво трябва да има сайтът на строителна фирма',
            'must_have' => [
                ['Галерия от завършени обекти', 'Преди и след, с града и вида на работата. Това убеждава повече от всеки текст.'],
                ['Как протича работата', 'Оглед, оферта, срок, работа, предаване. Клиентът знае какво го чака и кога.'],
                ['Форма за оглед с подробности и снимка', 'Адрес, вид на работата и снимка, за да отидете на оглед подготвени.'],
                ['Страница за всеки град или район', 'Хората търсят „ремонт на покрив Пловдив“, не „строителна фирма“. Страница за всеки район, в който реално работите.'],
                ['Данните на фирмата', 'ЕИК, адрес и истински телефон. При голяма поръчка хората проверяват с кого си имат работа.'],
            ],
            // SEO фаза 1 (21.12.2026): реалният проект е основният пример, сайтът за бранша е допълнителен.
            'real_project' => [
                'case' => 'pokrivi-burgas',
                'title' => 'Реален сайт на покривна фирма',
                'text' => 'Pokrivi Burgas е сайт на фирма за покривни услуги в Бургас. Има отделна страница за всяка от седемте основни услуги, галерия със снимки на завършени обекти и ясен процес от обаждането до готовия покрив.',
                'form_title' => 'Заявка за оглед със снимка',
                'form_text' => 'Посетителят описва проблема и прикачва снимка на покрива. Фирмата получава заявката по имейл автоматично и отива на оглед подготвена, без да губи време в уточняващи обаждания. На телефон бутоните за обаждане са на едно докосване от всяка страница.',
                'case_link' => 'Прочетете как го направихме',
                'more_title' => 'Още един пример за строителна фирма',
                'more_text' => 'Вижте и втория ни пример, подреден за строителна фирма с галерия, процес и форма за оглед.',
            ],
            'audiences_title' => 'За кого е този сайт',
            'audiences' => [
                ['Строителни фирми', 'Галерия от обекти, видове работа и форма за оглед с адрес и снимка. Клиентът вижда какво сте строили, преди да се обади.'],
                ['Покривни екипи', 'Отделна страница за всяка услуга, например смяна на керемиди, хидроизолация и улуци, и за всеки град, в който работите.'],
                ['Ремонтни фирми', 'Преди и след, цени по обем и работа, които се пишат ясно, за да няма изненади при поръчка.'],
                ['Фирми за хидроизолация', 'Обяснение какво е проблемът и как се решава, със снимки от реални обекти и форма, в която клиентът прикачва снимка на теча.'],
            ],
        ],
        'onlain-magazin' => [
            'blog_category' => 'onlayn-targoviya',
            'demo' => 'onlain-magazin', 'menu' => 'Онлайн магазин',
            'title' => 'Изработка на онлайн магазин',
            'seo_title' => 'Изработка на онлайн магазин за бизнеса | Creatium Lab',
            'seo_description' => 'Онлайн магазин с каталог, количка, плащане с карта или наложен платеж и имейли до клиентите. Вижте сайта и поискайте оферта.',
            'lead' => 'Ако приемате поръчки в съобщения или плащате процент на голяма платформа, свой магазин ви спестява и двете. Правим магазин, в който клиентите поръчват сами, и имейли, които ги връщат за следващата покупка.',
            'must_have_title' => 'Какво трябва да има един онлайн магазин',
            'must_have' => [
                ['Каталог със снимки, цени и наличност', 'Клиентът вижда всичко и поръчва сам, денем и нощем.'],
                ['Плащане и доставка, които хората ползват', 'Карта, наложен платеж, доставка до офис или адрес, според това какво продавате.'],
                ['Ясни условия за доставка и връщане', 'На едно място, за да няма въпроси преди поръчката.'],
                ['Имейли след покупка', 'Благодарност, напомняне за изоставена количка и писмо при нов продукт.'],
                ['Бърз на телефон', 'Повечето хора разглеждат и поръчват от телефона.'],
            ],
        ],
        'fitnes' => [
            // SEO фаза 2.1: примерна структура и два въпроса, специфични за бранша.
            'site_structure' => [
                'title' => 'Примерна структура на сайта',
                'intro' => 'Новият член иска да разбере кога са тренировките, колко струва и дали залата е за него. Структурата отговаря на тези въпроси в реда, в който идват.',
                'pages_title' => 'Страници и функции',
                'pages' => [
                    [
                        'Начална страница',
                        'Какви тренировки има, къде е залата и бутон за пробно посещение.',
                    ],
                    [
                        'График',
                        'Разписание по дни и часове като текст, който се чете на телефон и се вижда в Google.',
                    ],
                    [
                        'Тренировки и зали',
                        'Кратка страница за всяка услуга, например силови, йога или групови занимания, за кого е и какво да носи човекът.',
                    ],
                    [
                        'Треньори',
                        'Профил за всеки треньор с опит, специалност и часовете, в които води занимания.',
                    ],
                    [
                        'Карти и цени',
                        'Видове карти и какво включва всяка, ясно написано.',
                    ],
                    [
                        'Заявка за място или пробна тренировка',
                        'Избор на ден и час, име и телефон. Залата потвърждава.',
                    ],
                ],
                'journey_title' => 'Пътят на клиента от първото посещение до запитването',
                'journey' => [
                    [
                        'Откриване',
                        'Човекът търси фитнес в квартала и ви вижда в Google Maps или в резултатите.',
                    ],
                    [
                        'Проверка',
                        'Отваря графика и вижда има ли час, който му пасва.',
                    ],
                    [
                        'Сравнение',
                        'Разглежда картите и треньора, който води часа.',
                    ],
                    [
                        'Заявка',
                        'Избира ден за пробна тренировка и изпраща. Получавате заявката и му се обаждате.',
                    ],
                ],
                'note' => 'Структурата е пример и се уточнява с вас. Крайният обхват се записва в офертата.',
            ],
            'faq_extra' => [
                [
                    'Може ли сайтът да показва свободните места за тренировка?',
                    'Заявка за място можем да добавим. Показване на свободните места в реално време изисква система за записване, която следи бройките. Не обещаваме готова връзка с конкретно приложение и тя не е включена по подразбиране. Ако имате система, проверяваме какво позволява и го записваме в офертата.',
                ],
                [
                    'Може ли всеки треньор да има собствен профил и график?',
                    'Да. Всеки треньор може да има страница с опит и часовете, в които води занимания. Графикът на треньорите следва общия график, а кой и как го обновява уговаряме в офертата.',
                ],
            ],
            'blog_category' => 'sajtove',
            'demo' => 'fitnes', 'menu' => 'Фитнес',
            'title' => 'Изработка на сайт за фитнес',
            'seo_title' => 'Изработка на сайт за фитнес и спортно студио',
            'seo_description' => 'Сайт за фитнес с график на тренировките, карти с цени и запис за първа тренировка. Видим в Google, когато търсят зала наблизо.',
            'lead' => 'Който търси зала, сравнява графика, цените и разстоянието от дома си, преди да влезе при вас. Правим сайт, който показва тези три неща веднага, и ви показваме в Google, когато хората търсят фитнес в квартала ви.',
            'must_have_title' => 'Какво трябва да има сайтът на фитнес',
            'must_have' => [
                ['График на тренировките, който се чете на телефон', 'Групови занятия по дни и часове, като текст на страницата. Снимка на график в Instagram не излиза в търсенето.'],
                ['Картите с ясни цени', 'Месечна карта, карта за посещения и пробна тренировка, с цена до всяка. Който не вижда цена, често отива в залата, която я показва.'],
                ['Запис за първа тренировка', 'Три полета и бутон. Новият член избира ден, а вие му се обаждате, когато имате минута.'],
                ['Треньорите с лица и имена', 'Кратко представяне и снимка. Хората искат да знаят при кого ще тренират.'],
                ['Адрес, паркиране и работно време', 'Еднакви на сайта и в Google профила, включително почивните дни и празниците.'],
            ],
        ],
        'advokat' => [
            // SEO фаза 2.1: примерна структура и два въпроса, специфични за бранша.
            'site_structure' => [
                'title' => 'Примерна структура на сайта',
                'intro' => 'Човек идва с конкретен правен проблем. Сайтът го води от проблема към адвоката, който работи по него, и към кратка заявка за разговор.',
                'pages_title' => 'Страници и функции',
                'pages' => [
                    [
                        'Начална страница',
                        'Кои сте, в кой град сте и за какви случаи работите. Бутон за заявка и телефон, който се набира с едно натискане.',
                    ],
                    [
                        'Страница за всяка правна област',
                        'Наследствени дела, имоти, трудови спорове и каквото още поемате. Кога е нужен адвокат, какви документи да донесе човекът и какви са следващите стъпки.',
                    ],
                    [
                        'Адвокатите в кантората',
                        'Отделен профил за всеки адвокат с образование, области на работа и начин за записване на разговор с него.',
                    ],
                    [
                        'Хонорари и първа консултация',
                        'От какво зависи цената и как протича първата среща, доколкото кантората реши да го публикува.',
                    ],
                    [
                        'Въпроси и статии',
                        'Кратки отговори на въпросите, които чувате по телефона. Правната част проверявате вие.',
                    ],
                    [
                        'Запитване',
                        'Форма с избор на правна област, кратко описание и предпочитан начин за връзка. Отговорът идва на вашия имейл.',
                    ],
                ],
                'journey_title' => 'Пътят на клиента от първото посещение до запитването',
                'journey' => [
                    [
                        'Търсене',
                        'Човекът пише в Google проблема си и града, например „адвокат за наследство Пловдив“, и попада на страницата за тази област.',
                    ],
                    [
                        'Разбиране',
                        'Чете кога е нужен адвокат и какво да подготви, без да се налага да звъни за това.',
                    ],
                    [
                        'Доверие',
                        'Отваря профила на адвоката, който работи по тази област, и вижда опита му.',
                    ],
                    [
                        'Заявка',
                        'Избира областта, описва случая с няколко изречения и изпраща. Кантората преценява и му се обажда.',
                    ],
                ],
                'note' => 'Структурата е пример и се уточнява с вас. Крайният обхват се записва в офертата.',
            ],
            'faq_extra' => [
                [
                    'Може ли клиентът да избере правна област при запитване?',
                    'Да. Във формата може да има избор на област от списък, който съставяме с вас, и поле за кратко описание. Така кантората вижда към кого да насочи случая. Изборът не е правен съвет и не замества разговора.',
                ],
                [
                    'Как се представят няколко адвокати в една кантора?',
                    'Всеки адвокат може да има отделен профил с образование, области и начин за контакт, свързан със страниците на тези области. Текстовете и снимките одобрявате вие. Правилата за реклама на адвокати проверявате преди пускането.',
                ],
            ],
            'blog_category' => 'sajtove',
            'demo' => 'advokatska-kantora', 'menu' => 'Адвокат',
            'title' => 'Изработка на сайт за адвокат',
            'seo_title' => 'Изработка на сайт за адвокат и адвокатска кантора',
            'seo_description' => 'Сайт за адвокат с областите на практика, ориентировъчни хонорари и заявка за консултация. Подреден за търсене в Google.',
            'lead' => 'Човек, който търси адвокат, е в трудна ситуация и иска да види на кого се доверява. Правим спокоен сайт, който показва областите ви на работа, как протича първият разговор и колко приблизително струва, и работим всеки месец, за да ви намират в Google.',
            'must_have_title' => 'Какво трябва да има сайтът на адвокат',
            'must_have' => [
                ['Областите на практика на отделни страници', 'Наследство, имоти, търговско право, трудови спорове. Хората търсят конкретния си проблем, не просто „адвокат“.'],
                ['Ориентировъчни хонорари', 'От какво зависи цената и от колко започва. Първият въпрос на почти всеки клиент е колко ще струва.'],
                ['Адвокатите с лица, имена и опит', 'Снимка, образование и области на работа. Доверието започва от това кой ще води делото.'],
                ['Заявка за консултация без обаждане', 'Клиентът описва накратко случая и оставя телефон, а вие му звъните след заседание, не по време на него.'],
                ['Адрес, достъп и работно време', 'Къде е кантората, как се стига и кога приемате, еднакво със сайта и Google профила.'],
            ],
        ],
        'nedvizhimi-imoti' => [
            // SEO фаза 2.1: примерна структура и два въпроса, специфични за бранша.
            'site_structure' => [
                'title' => 'Примерна структура на сайта',
                'intro' => 'Купувачът сравнява много имоти и се спира на този, за който вижда достатъчно, за да поиска оглед. Структурата пази информацията за всеки имот на едно място.',
                'pages_title' => 'Страници и функции',
                'pages' => [
                    [
                        'Начална страница с търсене',
                        'Вид сделка, вид имот, квартал, стаи и цена, а под тях най-новите обяви.',
                    ],
                    [
                        'Списък с обяви',
                        'Филтри, снимка, квадратура и цена, за да се отсеят имотите бързо.',
                    ],
                    [
                        'Страница на имота',
                        'Галерия, план, етаж, отопление, такси и адрес или район на карта. Бутон за оглед и име на брокера.',
                    ],
                    [
                        'Брокерите',
                        'Профил за всеки брокер с квартали, телефон и обявите, по които работи.',
                    ],
                    [
                        'Продаваме вашия имот',
                        'Страница за собственици, които искат да предложат имот, с кратка форма за него.',
                    ],
                    [
                        'Заявка за оглед',
                        'Форма, в която имотът вече е посочен, с предпочитан ден и телефон.',
                    ],
                ],
                'journey_title' => 'Пътят на клиента от първото посещение до запитването',
                'journey' => [
                    [
                        'Търсене',
                        'Клиентът търси тристаен апартамент в квартала и стига до списъка с обяви или директно до имота.',
                    ],
                    [
                        'Отсяване',
                        'Подрежда по цена и стаи и отваря имотите, които отговарят.',
                    ],
                    [
                        'Проверка',
                        'Разглежда снимките, плана и разходите, преди да отдели време за оглед.',
                    ],
                    [
                        'Оглед',
                        'Избира ден и изпраща заявката. Брокерът вижда за кой имот е и му се обажда.',
                    ],
                ],
                'note' => 'Структурата е пример и се уточнява с вас. Крайният обхват се записва в офертата.',
            ],
            'faq_extra' => [
                [
                    'Може ли всеки брокер да има собствен профил?',
                    'Да. Профилът показва името, телефона, кварталите и имотите на брокера, а на всеки имот се вижда кой го води. Как се добавят и свалят брокери, уговаряме в офертата.',
                ],
                [
                    'Как клиентът заявява оглед на конкретен имот?',
                    'От страницата на имота с бутон и кратка форма за ден и телефон. Заявката пристига с посочен имот, за да не се налага да питате за кой става дума. Часът се уговаря след разговор, не се запазва автоматично.',
                ],
            ],
            'blog_category' => 'sajtove',
            'demo' => 'nedvizhimi-imoti', 'menu' => 'Недвижими имоти',
            'title' => 'Изработка на сайт за недвижими имоти',
            'seo_title' => 'Изработка на сайт за агенция за недвижими имоти',
            'seo_description' => 'Сайт за агенция за имоти с обяви и филтри, бърза заявка за оглед и оценка на имот. Подреден за търсене в Google.',
            'lead' => 'Купувачите и продавачите сравняват няколко агенции за вечер. Правим сайт с обяви, които се филтрират лесно, и ясна страница за продавачите, за да ви търсят и двете страни, и ви показваме в Google по градове и квартали.',
            'must_have_title' => 'Какво трябва да има сайтът на агенция за имоти',
            'must_have' => [
                ['Обяви с филтри по град, цена и стаи', 'Купувачът трябва да стигне до подходящия имот за няколко докосвания на телефона.'],
                ['Истински снимки и адрес на всяка обява', 'Хората сравняват с други обяви. Без снимки и ясно място обявата се пропуска.'],
                ['Заявка за оглед с удобно време', 'Три полета и бутон. Агентът потвърждава часа вместо да разменя десет съобщения.'],
                ['Страница за собствениците', 'Как оценявате имот, как протича продажбата и какво получава собственикът. Така ви намират и продавачите.'],
                ['Страница за всеки град или квартал', 'Хората търсят „апартаменти във Варна“, не „агенция за имоти“. Страница за районите, в които реално работите.'],
            ],
        ],
        'kashta-za-gosti' => [
            // SEO фаза 2.1: примерна структура и два въпроса, специфични за бранша.
            'site_structure' => [
                'title' => 'Примерна структура на сайта',
                'intro' => 'Гостът иска три неща, свободни дати, цена и увереност, че мястото е като на снимките. Всяка страница отговаря на едно от тях.',
                'pages_title' => 'Страници и функции',
                'pages' => [
                    [
                        'Начална страница',
                        'Снимка на мястото, къде се намира и за колко гости е. Избор на дати и брой гости още на първия екран.',
                    ],
                    [
                        'Стаи и апартаменти',
                        'Отделна страница за всяка стая или вариант за цялата къща с легла, удобства, снимки и цени по сезони.',
                    ],
                    [
                        'Цени и условия',
                        'Предварително плащане, отмяна, час на настаняване и напускане, домашни любимци. Същите правила, които казвате по телефона.',
                    ],
                    [
                        'Околността',
                        'Как се стига, паркиране и какво има наблизо, с карта.',
                    ],
                    [
                        'Заявка за дати',
                        'Дати, гости и стая. Изпраща се като запитване, което потвърждавате вие.',
                    ],
                    [
                        'Контакти и профил в Google',
                        'Телефон, Viber и еднакви данни на сайта и в профила ви на картата.',
                    ],
                ],
                'journey_title' => 'Пътят на клиента от първото посещение до запитването',
                'journey' => [
                    [
                        'Откриване',
                        'Гостът ви намира в Google Maps или в търсене за къща за гости в района.',
                    ],
                    [
                        'Преглед',
                        'Разглежда стаите и проверява цените за сезона, в който ще дойде.',
                    ],
                    [
                        'Избор',
                        'Посочва дати и брой гости и вижда коя стая му подхожда.',
                    ],
                    [
                        'Заявка',
                        'Изпраща заявката. Потвърждавате я по телефон или имейл и уговаряте плащането.',
                    ],
                ],
                'note' => 'Структурата е пример и се уточнява с вас. Крайният обхват се записва в офертата.',
            ],
            'faq_extra' => [
                [
                    'Може ли календарът да се синхронизира с Booking и Airbnb?',
                    'Не обещаваме готова синхронизация и тя не е част от пакетите по подразбиране. Възможна ли е зависи от порталите и от системата, която ползвате за резервации. Проверяваме го и ако е изпълнимо, го записваме с цена в офертата. Без синхронизация приемаме заявки, които вие потвърждавате, след като проверите календара си.',
                ],
                [
                    'Може ли да задавам сезонни цени?',
                    'Да, сайтът може да показва различни цени по сезони и за почивните дни. Промените по цени са част от поддръжката, а дали ще ги сменяте и сами, уговаряме в офертата.',
                ],
            ],
            'blog_category' => 'sajtove',
            'demo' => 'kashta-za-gosti', 'menu' => 'Къща за гости',
            'title' => 'Изработка на сайт за къща за гости',
            'seo_title' => 'Изработка на сайт за къща за гости и хотел',
            'seo_description' => 'Сайт за къща за гости със стаи, цена за избраните дати и директна резервация без комисиона. Видим в Google и на картата.',
            'lead' => 'Всяка резервация през голяма платформа ви струва комисиона. Правим сайт със стаите, цената за избраните дати и директна заявка, и ви показваме в Google и Google Maps, когато туристите търсят къде да отседнат във вашия град.',
            'must_have_title' => 'Какво трябва да има сайтът на къща за гости',
            'must_have' => [
                ['Стаите със снимки, цени и удобства', 'Всяка стая със своя страница и реални снимки. Гостът решава по тях, а не по описание.'],
                ['Директна заявка за дати', 'Гостът избира дати и брой хора, а вие потвърждавате. Без комисиона към платформа за всеки гост, който дойде директно.'],
                ['Какво има наблизо и как се стига', 'Забележителности, ски лифт, море или планина и разстояние. Туристът планира почивката по това.'],
                ['Отзиви на гости, които са истински', 'Само реални думи, дадени с разрешение. Отзив, който не е истински, руши доверието.'],
                ['Профил в Google с еднакви данни', 'Адрес, телефон и снимки, еднакви със сайта, за да излизате на картата, когато търсят настаняване наблизо.'],
            ],
        ],
        // Без `demo`: няма концептуален сайт за „малък бизнес“, затова страницата носи сама проблемите, решенията, пакета и въпросите си.
        'malak-biznes' => [
            'blog_category' => 'sajtove',
            'menu' => 'Малък бизнес',
            'title' => 'Изработка на сайт за малък бизнес',
            'seo_title' => 'Сайт за малък бизнес, изработка и поддръжка',
            'seo_description' => 'Сайт за малък бизнес с ясна цена на месец, бърз на телефон и видим в Google и Google Maps. Правим го и го поддържаме.',
            'lead' => 'Когато сте малък бизнес, нямате време да разбирате от сайтове. Правим ви сайт, който казва ясно какво предлагате, работи бързо на телефон и ви показва в Google, а след това го поддържаме вместо вас.',
            'must_have_title' => 'Какво трябва да има сайтът на малък бизнес',
            'must_have' => [
                ['Ясно какво предлагате и къде', 'Посетителят трябва да разбере за няколко секунди с какво се занимавате, в кой град работите и как да се свърже с вас.'],
                ['Телефон и форма за запитване на видимо място', 'Повечето хора решават от телефона си. Номерът се натиска с един пръст, а формата иска само най-нужното.'],
                ['Бързо зареждане и добър вид на телефон', 'Бавен или счупен на телефон сайт губи клиенти още преди да са прочели какво предлагате.'],
                ['Профил в Google, който съвпада със сайта', 'Адресът, работното време и телефонът са еднакви на сайта и в Google Maps, за да ви намират хората, които търсят наблизо.'],
                ['Собствен домейн и имейл с името на фирмата', 'Адрес на ваше име изглежда сериозно и остава ваш, дори да смените изпълнителя.'],
                ['Текстове, които можете да смените', 'Цени, работно време и новини се променят. Сайтът трябва да позволява това без да чакате седмици.'],
            ],
            'problems' => [
                ['Имате сайт, но той не носи запитвания', 'Той стои като визитка. Не казва кому е полезен, няма ясна покана за действие и почти никой не го намира.'],
                ['Не знаете кой се занимава със сайта', 'Хостинг, домейн, обновявания и сигурност са пръснати между няколко души или никой не ги следи, докато нещо спре.'],
                ['Конкуренцията излиза преди вас в Google', 'Когато клиентите търсят вашата услуга наблизо, виждат други фирми, защото техните профили и сайтове са по-ясни.'],
                ['Няма време за маркетинг', 'Работите в бизнеса си по цял ден. Сайтът и профилите се подреждат на тласъци, когато остане време, тоест рядко.'],
            ],
            'solutions' => [
                ['Сайт с една ясна цел', 'Всяка страница води посетителя към обаждане или запитване. Текстовете пишем на нормален език, без излишни думи.'],
                ['Всичко на едно място', 'Поемаме сайта, хостинга, сигурността и обновяванията. Знаете към кого да се обърнете и колко плащате на месец.'],
                ['Подредба за Google и AI асистентите', 'Настройваме профила ви в Google и подреждаме сайта така, че търсачките и асистентите като ChatGPT да разбират какво правите и къде.'],
                ['Фиксирана месечна цена', 'Плащате абонамент, а не голяма сума в началото. Знаете предварително какво получавате.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'За повечето малки фирми най-подходящ е Core Изграждане. Той включва сайта, профила в Google, хостинга и грижата за сигурността срещу месечен абонамент. Когато поискате повече клиенти от търсачките и рекламата, минавате на Pro Ускорение.'],
            'faq' => [
                ['Колко струва сайт за малък бизнес?', 'Пакет Core Изграждане е от €200 на месец. В цената са сайтът, хостингът и поддръжката. При годишно плащане получавате 2 месеца безплатно.'],
                ['Нужен ли ми е сайт, ако имам страница във Фейсбук?', 'Страницата в социална мрежа помага, но не е ваша и не се намира лесно в Google. Собственият сайт ви дава адрес, който контролирате, и място, където клиентите виждат цените и се свързват с вас.'],
                ['Колко време отнема да имам сайт?', 'Срокът зависи от това колко бързо ни дадете информацията и снимките. Конкретен срок уговаряме в офертата, преди да започнем.'],
                ['Мога ли да променям текстовете сам?', 'Да. Можете да смените цени, работно време и текстове без помощ или да ни пишете и ние го правим вместо вас.'],
                ['На чие име е домейнът и сайтът?', 'Домейнът се регистрира на вашата фирма и с ваш имейл. Повече за избора му има в статията ни за избор на домейн.'],
            ],
        ],
    ],

    // Сайтовете по браншове на /proekti (страниците са в resources/views/demos/<slug>.blade.php, адрес /demo/<slug>).
    // Бизнесите са измислени, но това не се пише никъде на публичните страници и картите нямат етикет (собствениците, ноември 2026).
    // Под всеки сайт има секция за бранша (partials/demo-case): problems = трудностите на бранша онлайн,
    // solutions = какво прави сайтът за тях, package = подходящ пакет (име от 'plans' или null = индивидуална оферта), faq.
    'demos' => [
        [
            'slug' => 'restorant', 'name' => 'Ресторант „Лозата“', 'industry' => 'Ресторант', 'g_industry_phrase' => 'ресторант', 'description' => 'Сайт за ресторант със сезонно меню, запазване на маса по ден и час и вечери със събития.',
            // Нов дизайн Г: какво е специалното в проекта (картата на началната страница) и какво следва след пускането (в края на страницата на сайта).
            'g_micro' => 'Менюто е по категории с цена на всяко ястие, а гостът заявява маса по ден, час и брой хора.',
            'g_facts' => [
                ['value' => '17', 'label' => 'ястия с цени в менюто'],
                ['value' => '5', 'label' => 'категории с филтър'],
                ['value' => '8', 'label' => 'часа за избор при резервация'],
            ],
            'after_launch' => [
                ['Заявките пристигат при вас', 'Заявките за маса идват на имейла ви, а вие ги потвърждавате по телефона.'],
                ['Менюто сменяте сами', 'Обновявате менюто, цените и работното време за минути, без да чакате никого.'],
                ['Профилът в Google остава верен', 'Работното време и адресът са еднакви на сайта и в Google, включително за празниците.'],
            ],
            'problems' => [
                ['Менюто е снимка в социалните мрежи', 'Гостът търси менюто от телефона и намира размазана снимка отпреди две години или PDF, който не се отваря.'],
                ['Резервациите се губят', 'Обаждания в най-натоварения час, съобщения на три места, бележки на хартия.'],
                ['Грешно работно време в Google', 'Хората идват пред затворена врата и пишат лош отзив, без да сте виновни.'],
            ],
            'solutions' => [
                ['Меню, което се чете на телефон', 'С цени, алергени и снимки, което обновявате сами за минути.'],
                ['Заявка за маса с няколко полета', 'Ден, час, брой хора и телефон. Запитването пристига при вас и по имейл.'],
                ['Работното време на видно място', 'Едно и също на сайта и в Google, включително за празниците.'],
                ['Видими в Google Maps', 'Попълнен профил в Google Business, за да излизате при „ресторант наблизо“.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'Ресторантът има нужда от бърз сайт с меню, заявка за маса и карта, плюс някой, който да сменя менюто и цените всеки месец. Когато искате повече гости от Google и AI търсачките, минавате на Pro Ускорение.'],
            'faq' => [
                ['Мога ли сам да сменям менюто и цените?', 'Да. Показваме ви как се прави и отнема няколко минути, без да ни се обаждате.'],
                ['Може ли гостите да резервират онлайн?', 'В сайта има форма за заявка за маса. Гостът изпраща ден, час и брой хора, а вие потвърждавате по телефона. Ако използвате система за резервации, можем да сложим връзка към нея.'],
                ['Ще излизаме ли в Google Maps?', 'Настройваме и попълваме профила ви в Google Business. Къде точно ще ви покаже Google зависи и от отзивите и близостта, затова не обещаваме позиция.'],
                ['Какво ни трябва, за да започнем?', 'Менюто, няколко хубави снимки на храната и залата, работното време и телефон за резервации.'],
            ],
        ],
        [
            'slug' => 'kashta-za-gosti', 'name' => 'Къща за гости „Бяла река“', 'industry' => 'Хотел и къща за гости', 'g_industry_phrase' => 'къща за гости', 'description' => 'Сайт за къща за гости със стаи, цена за избраните дати и директна резервация без комисиона.',
            'g_micro' => 'Гостът избира дати, брой гости и стая и веднага вижда цената за престоя. Резервацията е директно през сайта.',
            'g_facts' => [
                ['value' => '3', 'label' => 'стаи с цена на нощувка'],
                ['value' => '3', 'label' => 'полета до резервация'],
                ['value' => '6', 'label' => 'удобства на един екран'],
            ],
            'after_launch' => [
                ['Резервациите идват директно при вас', 'Гостът избира дати и стая, а заявката пристига на имейла и телефона ви.'],
                ['Цените и свободните дати сменяте сами', 'Сезонните цени, пакетите и снимките се обновяват за минути.'],
                ['Отзивите работят за вас', 'След престоя гостът получава покана да остави отзив в Google.'],
            ],
            'problems' => [
                ['Порталите взимат комисиона', 'От всяка резервация през големите сайтове си отива между 15 и 20 процента, а гостът остава техен клиент.'],
                ['Въпросите за цена и свободни дати', 'Всеки ден едни и същи съобщения. „Колко струва за двама?“, „Свободно ли е за уикенда?“'],
                ['Снимките не показват мястото', 'Тъмни снимки от телефон, без изгледа, закуската и това, което прави къщата различна.'],
            ],
            'solutions' => [
                ['Директна резервация', 'Гостът избира дати, гости и стая и вижда общата цена веднага.'],
                ['По-добра цена на вашия сайт', 'Ясно написана причина да резервира при вас, а не през портал.'],
                ['Стаи с цена и удобства', 'Всяка стая със снимки, площ, брой гости и какво включва нощувката.'],
                ['Какво да правят наоколо', 'Маршрути и забележителности с времето за път, за да изберат вас за повече нощувки.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'Къщата за гости има нужда от бърз сайт със стаите, цените и заявка за резервация, плюс някой, който да сменя сезонните цени и снимките. Когато искате повече директни резервации от Google, минавате на Pro Ускорение.'],
            'faq' => [
                ['Може ли гостите да резервират и плащат онлайн?', 'Да. Започваме със заявка за резервация, която потвърждавате вие. Ако искате плащане с карта или връзка с вашата система за резервации, го включваме в офертата.'],
                ['Ще спрем ли да плащаме комисиона на порталите?', 'За резервациите през вашия сайт не плащате комисиона. Порталите остават като допълнителен канал, а сайтът дава причина гостът да се върне директно.'],
                ['Може ли сайтът да е и на английски?', 'Да. Правим сайта на два езика, за да резервират и чуждестранни гости.'],
                ['Какво ни трябва, за да започнем?', 'Снимки на стаите и двора, цените по сезони, правилата за настаняване и телефон за връзка.'],
            ],
        ],
        [
            'slug' => 'salon', 'name' => 'Студио „Лавандула“', 'industry' => 'Козметичен салон', 'g_industry_phrase' => 'козметичен салон', 'description' => 'Сайт за салон с цена за всяка процедура и записване на час в три стъпки.',
            // Нов дизайн Г: какво е специалното в проекта (картата на началната страница) и какво следва след пускането (в края на страницата на сайта).
            'g_micro' => 'Клиентката избира процедура, специалист, ден и час в три стъпки и вижда цената, преди да запази.',
            'g_facts' => [
                ['value' => '3', 'label' => 'стъпки до запазен час'],
                ['value' => '16', 'label' => 'процедури с цена и време'],
                ['value' => '8', 'label' => 'часа за избор в деня'],
            ],
            'after_launch' => [
                ['Заявките за час идват при вас', 'Клиентката избира процедура и удобен ден, а вие потвърждавате часа.'],
                ['Цените и офертите сменяте сами', 'Сезонните оферти и новите процедури се променят от админ панела за минути.'],
                ['Грижа за сайта всеки месец', 'Хостингът, сигурността и дребните промени са поети, а вие работите с клиентките си.'],
            ],
            'problems' => [
                ['Клиентките питат едно и също', '„Колко струва?“, „Имате ли час в събота?“ Десетки съобщения, на които отговаряте между две процедури.'],
                ['Цените ги няма никъде', 'Без цени много хора просто не питат и отиват там, където ги виждат.'],
                ['Профилът в социалните мрежи не е ваш', 'Не излиза в Google, когато някой търси „козметичен салон“ във вашия квартал.'],
            ],
            'solutions' => [
                ['Услуги и цени на едно място', 'Всяка процедура с продължителност, цена и за кого е подходяща.'],
                ['Форма за записване', 'Клиентката избира процедура и удобен ден, а вие потвърждавате часа.'],
                ['Снимки на салона и екипа', 'Хората искат да видят къде отиват и при кого.'],
                ['Видими в търсенето', 'Сайт и профил в Google Business за търсения като „козметичен салон Лозенец“.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'Салонът има нужда от ясни услуги и цени, форма за записване и редовни промени по офертите. Всичко това е в пакета с месечната поддръжка.'],
            'faq' => [
                ['Има ли онлайн записване на час?', 'В сайта има форма за заявка. Клиентката избира процедура и удобен ден, а вие потвърждавате. Ако използвате платформа за записване, слагаме връзка към нея.'],
                ['Мога ли да сменям цените сама?', 'Да. Цените и услугите се сменят от админ панела за минути.'],
                ['Може ли сайтът да е в нашите цветове?', 'Да. Вашият сайт е във вашите цветове, с вашето лого и вашите снимки.'],
                ['Какво ни трябва, за да започнем?', 'Списък с услугите и цените, снимки на салона и екипа, лого и работно време.'],
            ],
        ],
        [
            'slug' => 'fitnes', 'name' => 'Студио „Пулс“', 'industry' => 'Фитнес и спортно студио', 'g_industry_phrase' => 'фитнес', 'description' => 'Сайт за фитнес студио с график на тренировките, карти с цени и запис за първа тренировка.',
            'g_micro' => 'Графикът показва всяка тренировка с треньор и свободни места, а първата тренировка се записва от сайта.',
            'g_facts' => [
                ['value' => '8', 'label' => 'тренировки в графика'],
                ['value' => '6', 'label' => 'дни с филтър'],
                ['value' => '3', 'label' => 'карти с цена'],
            ],
            'after_launch' => [
                ['Записванията идват сами', 'Новите хора се записват за първа тренировка от телефона, а вие получавате името и телефона им.'],
                ['Графика сменяте сами', 'Нов час, нов треньор или отменена тренировка се отразяват за минута.'],
                ['Напомняме на хората да се върнат', 'Имейл до тези, които са идвали веднъж и не са си взели карта.'],
            ],
            'problems' => [
                ['Графикът е снимка в социалните мрежи', 'Хората не знаят има ли място за довечера и питат в съобщения, на които никой не отговаря по време на тренировка.'],
                ['Цените се крият', 'Който не види цена на картата, не пита. Отива в залата, която я е написала.'],
                ['Новите идват веднъж', 'Пробната тренировка минава, никой не се обажда след нея и човекът повече не идва.'],
            ],
            'solutions' => [
                ['График със свободните места', 'По дни, с треньор, времетраене и бутон за запазване на място.'],
                ['Карти с ясни цени', 'Месечна и годишна цена една до друга и какво включва всяка карта.'],
                ['Запис за първа тренировка', 'Кратка форма с целта на човека, за да го посрещне правилният треньор.'],
                ['Треньорите с лица', 'Кой води тренировката и в какво е добър, защото хората избират треньор, не зала.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'Студиото има нужда от бърз сайт с графика, картите и запис за първа тренировка, плюс някой, който да го поддържа всеки месец. Когато искате повече нови членове от Google и реклама, минавате на Pro Ускорение.'],
            'faq' => [
                ['Може ли хората да запазват място за тренировка?', 'Да. Започваме със заявка за място. Ако използвате приложение за записване, слагаме връзка към него на всяка тренировка.'],
                ['Мога ли сам да сменям графика?', 'Да. Показваме ви как се прави и отнема няколко минути.'],
                ['Може ли да се продават карти онлайн?', 'Може. Плащането с карта се добавя по оферта, защото зависи от банката и вида на картите.'],
                ['Какво ни трябва, за да започнем?', 'Графикът, цените на картите, снимки на залата и на треньорите и телефон за връзка.'],
            ],
        ],
        [
            'slug' => 'dentalen-centar', 'name' => 'Дентален център „Бяла усмивка“', 'industry' => 'Дентален кабинет', 'g_industry_phrase' => 'дентален кабинет', 'description' => 'Спокоен сайт за дентален център с лекарите, цените и заявка за преглед.',
            // Нов дизайн Г: какво е специалното в проекта (картата на началната страница) и какво следва след пускането (в края на страницата на сайта).
            'g_micro' => 'Пациентът избира причина и удобно време за час, а ценоразписът е видим предварително.',
            'g_facts' => [
                ['value' => '6', 'label' => 'услуги с цена от'],
                ['value' => '7', 'label' => 'цени в ценоразписа'],
                ['value' => '4', 'label' => 'срока в калкулатора за вноски'],
            ],
            'after_launch' => [
                ['Заявките за преглед идват при вас', 'Пациентът оставя телефон и удобно време, а вие се обаждате след приема.'],
                ['Работа по видимостта всеки месец', 'Нови текстове за услугите и проследяване къде излизате в Google.'],
                ['Кратък отчет', 'Всеки месец виждате какво е свършено и какво предстои.'],
            ],
            'problems' => [
                ['Пациентите се притесняват', 'Преди да се обадят, искат да знаят кой ще ги лекува, колко ще струва и дали ще боли.'],
                ['Голяма конкуренция в търсенето', 'При „зъболекар Варна“ има десетки кабинети. Без сайт и Google профил оставате невидими.'],
                ['Обажданията прекъсват работата', 'Въпроси за цени и свободни часове по време на прием.'],
            ],
            'solutions' => [
                ['Екипът с лица и имена', 'Снимки и кратко представяне на лекарите, за да дойде пациентът при познат човек.'],
                ['Ясни услуги и ориентировъчни цени', 'Какво включва всяка процедура и от какво зависи цената.'],
                ['Форма за заявка за преглед', 'Пациентът оставя телефон и удобно време, а вие се обаждате, когато можете.'],
                ['Работа по видимостта всеки месец', 'Нови текстове за услугите и проследяване къде излизате в Google.'],
            ],
            'package' => ['name' => 'Pro Ускорение', 'why' => 'Търсенето на зъболекар е силно конкурентно. Има смисъл от работа всеки месец по видимостта в Google и AI търсачките, по нови текстове за услугите и имейли до пациентите.'],
            'faq' => [
                ['Може ли да показваме цени?', 'Да, и ви го препоръчваме, поне като „от … €“. Пациентите питат първо за цената.'],
                ['Ще ни намират ли при „зъболекар“ + града?', 'Работим всеки месец по сайта и по Google профила, за да ви показва Google по-често. Позиция не обещаваме, но всеки месец ви казваме къде сте.'],
                ['Какво е включено в месечната работа?', 'SEO работа по сайта, нови текстове, проследяване къде излизате в Google и кратък отчет всеки месец.'],
                ['Какво ни трябва, за да започнем?', 'Услугите, снимки на кабинета и екипа, кратко представяне на лекарите и работно време.'],
            ],
        ],
        [
            'slug' => 'advokatska-kantora', 'name' => 'Адвокатско дружество „Велчев и Барова“', 'industry' => 'Адвокатска кантора', 'g_industry_phrase' => 'адвокатска кантора', 'description' => 'Сайт за адвокатска кантора с областите на практика, ориентировъчни хонорари и заявка за консултация.',
            'g_micro' => 'Клиентът избира житейския си случай и вижда следващите стъпки и ориентировъчния хонорар.',
            'g_facts' => [
                ['value' => '12', 'label' => 'области на практика'],
                ['value' => '5', 'label' => 'случая с хонорар и срок'],
                ['value' => '3', 'label' => 'начина за консултация'],
            ],
            'after_launch' => [
                ['Запитванията идват подредени', 'Всяко запитване пристига с вида на случая и предпочитания начин за консултация.'],
                ['Статиите ви водят клиенти', 'Кратки отговори на честите правни въпроси, които хората търсят в Google.'],
                ['Профилът в Google е попълнен', 'Адрес, работно време и отзиви, за да ви намират при търсене на адвокат в града.'],
            ],
            'problems' => [
                ['Хората се страхуват от цената', 'Повечето не се обаждат на адвокат, защото не знаят колко ще им струва първият разговор.'],
                ['Сайтът говори на правен език', 'Клиентът не знае, че проблемът му се казва „вещно право“. Той търси „купувам апартамент, какво да проверя“.'],
                ['Няма как да изберат на кого да се доверят', 'Сайт без лица, стаж и области на работа изглежда като всички останали.'],
            ],
            'solutions' => [
                ['Случаите с думите на клиента', 'Купувам имот, развеждам се, дължат ми пари. Към всеки има какво следва, срок и хонорар.'],
                ['Ориентировъчни хонорари', 'Цената на първата консултация и на честите услуги е написана на сайта.'],
                ['Адвокатите със стаж и области', 'Клиентът вижда кой ще поеме случая му още преди да се обади.'],
                ['Заявка за консултация', 'В кантората, онлайн или по телефона, с кратко описание на случая.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'Кантората има нужда от сериозен сайт с областите на практика, екипа и заявка за консултация, плюс поддръжка всеки месец. Когато искате да излизате при търсене на конкретни правни въпроси, минавате на Pro Ускорение.'],
            'faq' => [
                ['Може ли адвокат да рекламира услугите си?', 'Да, в рамките на Закона за адвокатурата и етичните правила. Сайтът дава вярна информация за дейността, без обещания за изход от дело и без сравнения с колеги.'],
                ['Трябва ли да пишем хонорарите?', 'Не е задължително, но помага. Ориентировъчните суми махат страха от първото обаждане. Вие решавате кои да се виждат.'],
                ['Ще пишете ли статиите вместо нас?', 'Подготвяме темите и чернова, а вие проверявате правната част. Така текстът е верен и се чете лесно.'],
                ['Какво ни трябва, за да започнем?', 'Областите на практика, кратки биографии и снимки на адвокатите и адресът на кантората.'],
            ],
        ],
        [
            'slug' => 'avtoservis', 'name' => 'Автосервиз „Мотор Про“', 'industry' => 'Автосервиз', 'g_industry_phrase' => 'автосервиз', 'description' => 'Сайт за автосервиз с калкулатор за цената на ремонта и запазване на час.',
            // Нов дизайн Г: какво е специалното в проекта (картата на началната страница) и какво следва след пускането (в края на страницата на сайта).
            'g_micro' => 'Калкулаторът смята ориентировъчна цена по размера на колата и избраните ремонти.',
            'g_facts' => [
                ['value' => '8', 'label' => 'ремонта с цена и време'],
                ['value' => '4', 'label' => 'размера кола в калкулатора'],
                ['value' => '6', 'label' => 'групи услуги'],
            ],
            'after_launch' => [
                ['Обажданията и запитванията идват при вас', 'Клиентът звъни с един клик или изпраща марка, модел и проблем.'],
                ['Цените сменяте сами', 'Обновявате цените за честите услуги и работното време, когато се промени нещо.'],
                ['Напомняния до клиентите', 'По желание подготвяме имейли за смяна на масло или сезонните гуми до клиентите, които са се съгласили.'],
            ],
            'problems' => [
                ['Клиентът търси в стрес', 'Колата е спряла и човекът звъни на първия сервиз, който излезе на телефона му.'],
                ['Недоверие към цените', 'Хората се страхуват от „ще видим колко ще излезе“ и избират сервиз, който показва ориентировъчни цени.'],
                ['Клиентите забравят да се върнат', 'Смяна на масло, гуми, годишен преглед. Клиентите идват при първия, който им напомни.'],
            ],
            'solutions' => [
                ['Телефонът винаги на един клик', 'Голям бутон за обаждане горе на страницата, на всеки телефон.'],
                ['Цени за най-честите услуги', 'Диагностика, смяна на масло, гуми, поне с цена „от … €“.'],
                ['Бързо запитване', 'Марка, модел и проблем в три полета, а вие се обаждате.'],
                ['Напомнящи имейли', 'По желание и автоматично напомняне за смяна на масло или за сезонните гуми.'],
            ],
            'package' => ['name' => 'Core Изграждане', 'why' => 'Сервизът има нужда от бутон за обаждане, цени за честите услуги и карта. Месечната поддръжка покрива промените по цените, сигурността и отчета за посещенията.'],
            'faq' => [
                ['Трябва ли да показваме цени?', 'Не е задължително, но ориентировъчните цени за честите услуги печелят доверие и спестяват телефонни въпроси.'],
                ['Може ли клиентите да се записват за час?', 'В сайта има форма за запитване. Клиентът изпраща колата и проблема, а вие му се обаждате с удобен час.'],
                ['Можете ли да пращате напомняния на клиентите?', 'Да, това е отделната ни услуга „Имейл кампании“. Изпращаме напомняния за масло, гуми и годишен преглед до клиентите, които са се съгласили.'],
                ['Какво ни трябва, за да започнем?', 'Списък с услугите, ориентировъчни цени, снимки на сервиза и работно време.'],
            ],
        ],
        [
            'slug' => 'pokrivi', 'name' => '„Здрав покрив“', 'industry' => 'Строителство и покриви', 'g_industry_phrase' => 'строителна фирма', 'description' => 'Сайт за покривна фирма с калкулатор за цена, обекти преди и след и безплатен оглед.',
            // Нов дизайн Г: какво е специалното в проекта (картата на началната страница) и какво следва след пускането (в края на страницата на сайта).
            'g_micro' => 'Калкулаторът смята ориентировъчна цена по площ и покритие, а огледът се заявява със снимка.',
            'g_facts' => [
                ['value' => '4', 'label' => 'вида покритие в калкулатора'],
                ['value' => '4', 'label' => 'вида работа за избор'],
                ['value' => '3', 'label' => 'обекта преди и след'],
            ],
            'after_launch' => [
                ['Заявките за оглед идват с подробности', 'Адрес, вид на покрива и снимка, за да отидете на оглед подготвени.'],
                ['Нови обекти в галерията', 'Добавяте завършените обекти и текстове за тях, за да расте доверието.'],
                ['Работа по видимостта всеки месец', 'Страници за районите, в които работите, и проследяване къде излизате в Google.'],
            ],
            'problems' => [
                ['Голяма сума, голямо недоверие', 'Клиентът ще плати хиляди евро и иска доказателства, че няма да изчезнете по средата.'],
                ['Без снимки на работата', 'Без примери от реални обекти фирмата изглежда като всяка друга обява.'],
                ['Запитванията идват без подробности', 'Обаждане „колко струва покрив?“ без размер, адрес и снимка.'],
            ],
            'solutions' => [
                ['Галерия от реални обекти', 'Преди и след, с града и вида на работата.'],
                ['Ясен процес', 'Оглед, оферта, срок, работа, предаване. Клиентът знае какво го чака.'],
                ['Форма за оглед с подробности', 'Адрес, вид на покрива и снимка, за да дойдете подготвени.'],
                ['Видимост по градове', 'Страници за районите, в които работите, и работа по Google всеки месец.'],
            ],
            'package' => ['name' => 'Pro Ускорение', 'why' => 'Всеки клиент е голяма поръчка, а хората търсят фирма в своя град. Затова има смисъл от работа всеки месец по видимостта и от нови текстове за завършените обекти.'],
            'faq' => [
                ['Може ли клиентът да изпрати снимка на покрива?', 'Да, формата може да приема снимка. Така отивате на оглед подготвени.'],
                ['Работим в няколко града. Може ли да излизаме във всеки?', 'Правим отделни страници за районите, в които реално работите, и работим по видимостта там всеки месец.'],
                ['Какво е включено в месечната работа?', 'SEO работа по сайта, нови текстове (например за завършени обекти), проследяване къде излизате в Google и кратък отчет всеки месец.'],
                ['Какво ни трябва, за да започнем?', 'Снимки от завършени обекти, списък с услугите, районите, в които работите, и телефон за огледи.'],
            ],
        ],
        [
            'slug' => 'nedvizhimi-imoti', 'name' => 'Агенция за имоти „Нов праг“', 'industry' => 'Недвижими имоти', 'g_industry_phrase' => 'агенция за имоти', 'description' => 'Сайт за агенция за имоти с търсачка, обяви с филтри, кредитен калкулатор и безплатна оценка.',
            'g_micro' => 'Търсачката филтрира обявите по вид, квартал, стаи и цена, а кредитният калкулатор смята месечната вноска.',
            'g_facts' => [
                ['value' => '6', 'label' => 'обяви с площ и етаж'],
                ['value' => '5', 'label' => 'критерия в търсачката'],
                ['value' => '3', 'label' => 'плъзгача в кредитния калкулатор'],
            ],
            'after_launch' => [
                ['Заявките за оглед идват при брокера', 'Всяка заявка пристига с имота и телефона на купувача.'],
                ['Обявите качвате сами', 'Нов имот със снимки, цена и описание се добавя за няколко минути.'],
                ['Продавачите ви намират сами', 'Страницата за безплатна оценка носи нови имоти за продажба.'],
            ],
            'problems' => [
                ['Обявите живеят само в порталите', 'Там имотът ви стои до този на конкуренцията, а купувачът не помни коя агенция го е показала.'],
                ['Трудно се намират продавачи', 'Купувачи има. Липсват хора, които да ви доверят имота си за продажба.'],
                ['Купувачите не вярват на обявите', 'Стари снимки, имоти, които вече са продадени, и цени, които се оказват други.'],
            ],
            'solutions' => [
                ['Собствен каталог с търсачка', 'Купувачът филтрира по вид, квартал, стаи и цена и заявява оглед от обявата.'],
                ['Безплатна оценка на имот', 'Форма за продавачи, която ви носи нови имоти, вместо да ги търсите.'],
                ['Кредитен калкулатор', 'Купувачът вижда вноската си и ви търси за консултация.'],
                ['Брокерите с лица и сделки', 'Доверието идва от хората, не от логото.'],
            ],
            'package' => ['name' => null, 'why' => 'Сайтът за имоти е извън стандартните пакети, защото зависи от броя обяви, филтрите и връзката с порталите. Правим индивидуална оферта след кратък разговор.'],
            'faq' => [
                ['Може ли обявите да се качват автоматично и в порталите?', 'Зависи от портала. Някои приемат автоматично подаване, при други обявата се качва отделно. Уточняваме го в офертата.'],
                ['Колко имота може да има сайтът?', 'Колкото ви трябват. Каталогът и филтрите растат заедно с агенцията.'],
                ['Мога ли сам да добавям и свалям обяви?', 'Да. Добавяте имот, сменяте цената или го отбелязвате като продаден за минути.'],
                ['Защо няма цена в пакетите?', 'Защото сайтът за имоти зависи от каталога, филтрите и интеграциите. Казвате ни какво ви трябва и получавате точна оферта.'],
            ],
        ],
        [
            'slug' => 'onlain-magazin', 'name' => '„Медена пита“', 'industry' => 'Онлайн магазин', 'g_industry_phrase' => 'онлайн магазин', 'description' => 'Онлайн магазин за пчелни продукти с каталог, работеща количка и лента до безплатна доставка.',
            // Нов дизайн Г: какво е специалното в проекта (картата на началната страница) и какво следва след пускането (в края на страницата на сайта).
            'g_micro' => 'Каталогът е с филтри по категории, а количката показва колко остава до безплатна доставка.',
            'g_facts' => [
                ['value' => '8', 'label' => 'продукта с цена и грамаж'],
                ['value' => '3', 'label' => 'категории с филтър'],
                ['value' => '40 €', 'label' => 'праг за безплатна доставка'],
            ],
            'after_launch' => [
                ['Поръчките идват в един списък', 'Клиентът поръчва сам, а вие виждате всичко на едно място.'],
                ['Продуктите и наличностите сменяте сами', 'Добавяте продукти, цени и наличности без помощ.'],
                ['Имейл до клиентите при нова реколта', 'Писмо до хората, които вече са купували, когато има нов или сезонен продукт.'],
            ],
            'problems' => [
                ['Поръчки в съобщения', 'Всяка поръчка е разговор. „Колко струва?“, „Имате ли?“, „Как да платя?“'],
                ['Клиентите купуват веднъж', 'След първата поръчка нямате как да им напомните, че има нова реколта.'],
                ['Платформите взимат процент', 'Големите платформи взимат комисиона от всяка продажба, а клиентите не са ваши.'],
            ],
            'solutions' => [
                ['Каталог с количка', 'Продукти със снимки, цени и описание. Клиентът поръчва сам, денем и нощем.'],
                ['Ясни условия', 'Доставка, плащане и връщане на едно място, за да няма въпроси.'],
                ['Имейл кампании', 'Писмо до клиентите, когато има нова реколта или сезонен продукт.'],
                ['Бърз на телефон', 'Повечето хора разглеждат и поръчват от телефона.'],
            ],
            'package' => ['name' => null, 'why' => 'Онлайн магазинът е извън стандартните пакети, защото зависи от броя продукти, плащанията и доставките. Правим индивидуална оферта след кратък разговор.'],
            'faq' => [
                ['Колко продукта може да има магазинът?', 'Колкото ви трябват. Каталогът може да расте заедно с магазина.'],
                ['Може ли плащане с карта и наложен платеж?', 'Да, настройваме начините на плащане и доставка, които ви трябват. Уточняваме ги в офертата.'],
                ['Мога ли сам да добавям продукти?', 'Да. Добавяте и сменяте продукти, цени и наличности сами.'],
                ['Защо няма цена в пакетите?', 'Защото магазинът зависи от много неща, като продукти, плащания и доставки. Казвате ни какво ви трябва и получавате точна оферта.'],
            ],
        ],
    ],

    // Темите в падащото меню на контактната форма. Ключът е стойността във формата (еднаква на двата езика),
    // а в админ панела и в имейла се записва българският текст.
    // Формата за запитване на стъпки (цел → бизнес → кога → контакт). Ключът е стойността във формата,
    // текстът е по език; запитването и админът пазят българския текст.
    'contact_goals' => [
        'website' => 'Нов или по-добър сайт',
        'google' => 'Повече клиенти от Google и Google Maps',
        'reviews' => 'Google профил и отзиви',
        'ai' => 'Видимост в AI асистентите (ChatGPT, Gemini)',
        'email' => 'Имейли към клиентите',
        'support' => 'Поддръжка, сигурност и скорост',
    ],
    'contact_timelines' => [
        'asap' => 'Възможно най-скоро',
        'month' => 'До един месец',
        'quarter' => 'В следващите 3 месеца',
        'exploring' => 'Само проучвам',
    ],

    // Единственият телефон, който дизайн Г показва (13.11.2026); старият дизайн показва всички от contact.phones.
    'g_phone' => env('CREATIUM_G_PHONE', '+359 877 200 546'),

    // „Месечен маркетингов бюджет“ в контактната форма на дизайн Г (по желание). Ключът е стойността на полето.
    'contact_budgets' => [
        'under-1000' => 'Под €1 000',
        '1000-2000' => '€1 000 до €2 000',
        '2000-5000' => '€2 000 до €5 000',
        '5000-10000' => '€5 000 до €10 000',
        '10000-20000' => '€10 000 до €20 000',
        'over-20000' => 'Над €20 000',
    ],
    // Нов дизайн Г, трети кръг: единствената контактна форма (бюджет и „конкретни направления“). Ключът е стойността във формата.
    'contact_budgets_g' => [
        'not-sure' => 'Не съм сигурен, търся препоръка',
        '200-500' => '€200 до €500',
        '500-800' => '€500 до €800',
        '800-1500' => '€800 до €1 500',
        '1500-3000' => '€1 500 до €3 000',
        'over-3000' => 'Над €3 000',
    ],

    'contact_directions_g' => [
        'website' => 'Уебсайт с чист код и поддръжка',
        'google' => 'Google Бизнес профил и управление на отзиви',
        'seo' => 'SEO и видимост в AI търсачки (ChatGPT, Gemini)',
        'ads' => 'Реклама в Google и Meta',
        'email' => 'Имейл маркетинг и автоматизации',
        'software' => 'Разработка на собствен софтуер и интеграции',
    ],

    // „От какво се интересувате“ в контактната форма (собствениците, ноември 2026). Ключът е стойността във формата.
    'contact_interests' => [
        'website' => 'Изработка на сайт',
        'seo' => 'SEO и видимост в Google и AI',
        'google' => 'Google профил и отзиви',
        'ads' => 'Реклами в Google и Meta',
        'email' => 'Имейл маркетинг',
        'support' => 'Поддръжка на сайта',
    ],

    'contact_topics' => [
        'new-system' => 'Изграждане на нова дигитална система (Уебсайт + Маркетинг)',
        'modernization' => 'Модернизация на съществуващ сайт и маркетингова оптимизация',
        'support' => 'Техническа поддръжка, аналитика и дигитално развитие',
    ],

    // Пакети (/paketi). Окончателната структура на собствениците (ноември 2026). Редовете в *_items може да започват с „Заглавие: “ – частта преди двоеточието се показва удебелена.
    // Един модел на цените (17.11.2026): само месечен абонамент, без еднократна стартова цена и без капаро. prices: един ред, първото число в него е месечната сума;
    // от нея и от billing.yearly_months се смята годишното плащане (App\Support\PlanBilling). deposit е остатък от стария модел и е празно (празно = скрито).
    // Новите ключове (trust, compare, steps, terms, faq_*) и полетата year_total / upgrade_note / button на пакет скриват секцията си, когато са празни.
    // compare: values е по една стойност за всеки пакет по ред: yes, no или кратък текст.
    // faq_groups / faq_questions: кои въпроси от 'questions' се показват на страницата (по тема или по точния текст на въпроса).
    'plans' => [
        'intro' => 'Три начина да работим заедно, от професионално онлайн присъствие до външен маркетингов отдел на вашата компания.',
        // Нов дизайн Г, четвърти кръг (одит на собствениците): пакетите и петте стъпки. Четат се само от g-изгледите. Годишната сума е месечната × 10.
        'g_title' => 'План за всеки етап от вашия бизнес',
        'g_subtitle' => 'От стартиращата идея до мащабирането на пазара, изграждаме устойчив дигитален фундамент, поддържаме го стабилен и ви осигуряваме дългосрочен ръст. Разгледайте пакетите ни и изберете решението, което отговаря точно на настоящите ви цели.',
        'g_includes_label' => 'Какво включва',
        'g_yearly_note' => '2 месеца безплатно',
        // Страница Пакети в Г (ноември 2026): думите от заглавието в цвят, бележката под картите и голямото число в гаранцията.
        'g_title_accent' => ['вашия бизнес'],
        'g_cards_note' => 'Enterprise Партньорство е по индивидуална оферта. Бюджетът за реклама във Facebook и Instagram се плаща от вас директно на Meta.',
        'g_guarantee_days' => '60',
        'g_guarantee_unit' => 'дни',
        'g_items' => [
            [
                'name' => 'Изграждане',
                'tag' => 'CORE',
                'from' => 'от',
                'monthly' => 200,
                'yearly' => 2000,
                'audience' => 'Нови или малки бизнеси, които нямат изградено онлайн присъствие, не използват активен маркетинг или настоящият им сайт просто не генерира запитвания и продажби. Фокусът тук е бързото излизане на пазара, изграждането на първоначално доверие и привличането на първите клиенти.',
                'groups' => [
                    [
                        'title' => 'Стратегия и позициониране',
                        'points' => [
                            ['title' => 'Разбор на бизнеса', 'text' => 'Проучване на нишата, конкурентите и хората във вашия район за изваждане на най-важните ви търговски предимства.'],
                            ['title' => 'Подредба според търсенето', 'text' => 'Структуриране на сайта спрямо това какво реално търсят хората наблизо за задържане на вниманието им след първия клик.'],
                            ['title' => 'Консултации и разяснения', 'text' => 'Обясняване на всяко решение на нормален език за пълна яснота как работи то за вас.'],
                        ],
                    ],
                    [
                        'title' => 'Разработка, платформи и визия',
                        'points' => [
                            ['title' => 'Уебсайт с чист код (Custom Code)', 'text' => 'Изграждане на сайта без тежки и бавни платформи за осигуряване на светкавична скорост, висока сигурност и безупречна работа на мобилни устройства.'],
                            ['title' => 'Оптимизация за AI търсачки (GEO)', 'text' => 'Подготовка на сайта и бранда ви така, че новите AI асистенти (като ChatGPT, Gemini и Perplexity) да препоръчват именно вашия бизнес пред конкурентите.'],
                            ['title' => 'Google Business Profile (Google Maps)', 'text' => 'Пълна настройка и оптимизация на профила ви за бързо откриване от хора, които търсят услуги наблизо в момента.'],
                            ['title' => 'Бранд идентичност', 'text' => 'Изработка на лого, избор на цветова палитра, шрифтове и основни графични елементи.'],
                            ['title' => 'Копирайтинг за сайта', 'text' => 'Написване на точни, ясни и убедителни текстове за основните страници.'],
                            ['title' => 'Базово проследяване', 'text' => 'Настройка на Google Analytics 4 и Meta Pixel за отчитане откъде идват първите посетители и запитвания.'],
                        ],
                    ],
                    [
                        'title' => 'Техническа грижа и поддръжка',
                        'points' => [
                            ['title' => 'Хостинг, SSL и сигурност', 'text' => 'Пълно поемане на хостинга, SSL сертификата, денонощната защита, ежедневните архиви и техническото обслужване за работа на сайта без прекъсване.'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Ускорение',
                'tag' => 'PRO',
                'from' => 'от',
                'monthly' => 400,
                'yearly' => 4000,
                'audience' => 'Подходящо за бизнеси с работещ продукт, които търсят предвидимост. Фокусът тук не е просто да имате сайт, а активно да привличате нови клиенти всеки ден чрез реклами в Google и Meta, специализирани имейл кампании и персонализиран софтуер според нуждите на бизнеса.',
                'groups' => [
                    [
                        'title' => 'Маркетинг стратегия и контрол',
                        'points' => [
                            ['title' => 'Премахване на излишните разходи в Google', 'text' => 'Спиране на грешните търсения (изключващи думи) и отделяне на хората, които вече ви знаят по име, за инвестиране на рекламата само в реални клиенти.'],
                            ['title' => 'Развиване на рекламна стратегия за Meta', 'text' => 'Създаване на текстове, концепции и задания за визии и видеа въз основа на това защо хората реално купуват от вас.'],
                            ['title' => 'Редовни оперативни разговори', 'text' => 'Обсъждане на резултатите, анализ какво работи и планиране на следващите стъпки.'],
                        ],
                    ],
                    [
                        'title' => 'Управление на каналите, софтуер и кампании',
                        'points' => [
                            ['title' => 'Уебсайт с чист код и поддръжка', 'text' => 'Изработка и пълна поддръжка на бърз сайт с включен хостинг, сигурност и редовни обновявания на съдържанието.'],
                            ['title' => 'Оптимизация за AI търсачки (GEO)', 'text' => 'Пълно структуриране на информацията за превръщане на бранда в първия препоръчван вариант в ChatGPT, Gemini и Perplexity.'],
                            ['title' => 'Google Ads (Search & Performance Max)', 'text' => 'Настройка и управление на реклами в търсачката за хората, които вече търсят да купят вашите продукти или услуги.'],
                            ['title' => 'Meta Ads (Facebook & Instagram)', 'text' => 'Изграждане на рекламни кампании, тестване на нови визии, видеа и текстове за привличане на нови клиенти.'],
                            ['title' => 'Изграждане на целеви страници (Landing Pages)', 'text' => 'Проектиране и програмиране на специализирани страници за конкретни оферти и по-висок процент конверсия.'],
                            ['title' => 'Имейл маркетинг за откриване на контакти', 'text' => 'Изпращане на масови съобщения и кампании чрез специализирана система за намиране на нови потенциални клиенти.'],
                            ['title' => 'Разработка на собствен софтуер', 'text' => 'Изграждане на персонализирани софтуерни модули, скриптове и вътрешни инструменти за автоматизиране на работния процес.'],
                            ['title' => 'Управление на отзивите (Google Maps)', 'text' => 'Системно събиране на добри отзиви за повишаване на процента клиенти от сайта.'],
                        ],
                    ],
                    [
                        'title' => 'Прозрачен анализ и проследяване',
                        'points' => [
                            ['title' => 'GA4 & Meta CAPI проследяване', 'text' => 'Настройка на Server-Side проследяване (Conversions API) за обучаване на рекламите спрямо истинските клиенти, а не спрямо обикновени кликове.'],
                        ],
                    ],
                ],
            ],
            [
                'name' => 'Партньорство',
                'tag' => 'ENTERPRISE',
                'from' => 'от',
                'monthly' => 600,
                'yearly' => 6000,
                'audience' => 'Подходящо за утвърдени компании, онлайн магазини и B2B бизнеси, които търсят мащабиране и доминиране на пазара. Тук работата е като пълен маркетинг и технологичен отдел, който оптимизира цялата бизнес икономика, управлява множество рекламни канали, разработва софтуерни системи и автоматизира продажбите.',
                'groups' => [
                    [
                        'title' => 'Маркетинг, технологии и скалиране',
                        'points' => [
                            ['title' => 'Синхронизиран рекламен микс', 'text' => 'Meta намира новия трафик, Google хваща готовото намерение, а новите AI търсачки препоръчват вашия бранд.'],
                            ['title' => 'Икономика на поръчката и скалиране', 'text' => 'Работим по цената за нов клиент (CAC), средната поръчка (AOV), повторните покупки и реалния марж след рекламата.'],
                            ['title' => 'Автоматизирани имейл фунии и CRM', 'text' => 'Свързваме сайта с търговския ви екип и връщаме вече спечеления клиент за 2-ра и 3-та покупка без нов рекламен разход.'],
                            ['title' => 'Персонален маркетинг стратег', 'text' => 'Следим числата и съпоставяме рекламните отчети с банковата сметка, за да растете без загуба.'],
                        ],
                    ],
                ],
            ],
        ],
        'g_steps_title' => 'Нашите 5 стъпки',
        'g_steps' => [
            ['title' => 'Първичен контакт и заявка', 'text' => 'Попълвате формата за контакт или се свързвате с нас директно по телефона. На този етап събираме първоначалната информация за вашия проект, настоящото онлайн присъствие и основните предизвикателства, пред които сте изправени.'],
            ['title' => 'Стратегически разговор и анализ', 'text' => 'В рамките на 24 часа провеждаме подробна консултация. Анализираме нишата, конкурентната среда, техническите изисквания и специфичните цели на бизнеса ви. Дефинираме точния обхват на нужните системи, от архитектурата на сайта до маркетинг каналите и софтуерните интеграции.'],
            ['title' => 'Концепция, демо и предложение', 'text' => 'Изготвяме индивидуално техническо и стратегическо предложение. Разработваме начално демо на концепцията, за да видите визуалната посока, структурата и функционалността на бъдещата платформа, съобразени с конкретните нужди и мащаб на вашия бизнес.'],
            ['title' => 'Разработка, софтуерни интеграции и одобрение', 'text' => 'След потвърждение на офертата преминаваме към същинското програмиране на чист код, изграждане на маркетинг фуниите, настройка на проследяващите системи и разработка на необходимите софтуерни модули. Стандартният срок за изпълнение е от 1 до 2 седмици, като през целия период поддържаме обратна връзка.'],
            ['title' => 'Финални тестове и официален старт', 'text' => 'Преминаваме през пълен одит на кода, сигурността, бързодействието на мобилни устройства и интеграциите с аналитичните платформи. Сайтът и рекламните системи тръгват официално онлайн едва след вашия финален преглед и окончателно потвърждение.'],
        ],
        // Превключвател Месечно / Годишно над пакетите: при годишно плащане 2 месеца от абонамента са безплатни (yearly_months платени от 12).
        'billing' => [
            'yearly_months' => 10,
            'yearly_label' => 'Годишно, 2 месеца безплатно',
            'note' => 'Годишното плащане е за 12 месеца абонамент, платени като 10. Enterprise Партньорство е по индивидуална оферта.',
        ],
        'trust' => [
            ['icon' => 'eye', 'text' => 'Одобрение преди пускане. Виждате сайта и го одобрявате, преди да тръгне'],
            ['icon' => 'file-contract', 'text' => 'Месечен абонамент. Плащате само месечната такса на избрания пакет'],
            ['icon' => 'lock', 'text' => 'Домейнът, профилите и достъпите са на ваше име'],
            ['icon' => 'envelope-open-text', 'text' => 'Отговор до 1 работен ден'],
            ['icon' => 'tag', 'text' => 'Фиксирана цена в офертата'],
        ],
        'items' => [
            [
                'name' => 'Core Изграждане',
                'badge' => '',
                'highlighted' => false,
                'audience' => 'Всичко необходимо, за да присъства бизнесът ви професионално онлайн.',
                'prices' => ['от €200 / месец'],
                'deposit' => '',
                'year_total' => '',
                'upgrade_note' => '',
                'button' => '',
                // Кратък списък за картата (до 5 реда); пълният списък е в „Вижте всичко включено“.
                'card_items' => [
                    'Брандиране',
                    'Изработка на уебсайт',
                    'Google Business Profile',
                    'Базова SEO оптимизация',
                    'Хостинг, поддръжка и месечен отчет',
                ],
                'build_title' => 'Какво включва',
                'build_items' => [
                    'Брандиране: Лого, цветове и базова визуална идентичност.',
                    'Изработка на уебсайт',
                    'Google Business Profile',
                    'Базова SEO оптимизация',
                    'Настройка на Google Analytics и Meta Pixel',
                    'Хостинг, техническа поддръжка и архиви',
                    'До 4 съдържателни единици месечно: Публикации и базово управление на социалните канали.',
                    'Месечен отчет',
                ],
                'monthly_title' => '',
                'monthly_items' => [],
            ],
            [
                'name' => 'Pro Ускорение',
                'badge' => 'Препоръчваме',
                'highlighted' => true,
                'audience' => 'Не просто присъствие онлайн, а постоянна маркетингова активност, която помага на бизнеса ви да расте.',
                'prices' => ['от €400 / месец'],
                'deposit' => '',
                'year_total' => '',
                'upgrade_note' => '',
                'button' => '',
                // Кратък списък за картата (до 5 реда); пълният списък е в „Вижте всичко включено“.
                'card_items' => [
                    'Всичко от Core Изграждане',
                    'Развитие на бранда и маркетингова стратегия',
                    'SEO развитие и управление на отзиви',
                    'Управление на една рекламна платформа',
                    'Имейл маркетинг и оптимизация на конверсиите',
                ],
                'build_title' => 'Включва всичко от Core Изграждане, плюс',
                'build_items' => [
                    'Развитие на бранда и маркетингова стратегия',
                    'До 8 съдържателни единици месечно',
                    'SEO развитие и оптимизация на съдържанието',
                    'Google Business Profile и управление на отзиви',
                    'Управление и проследяване на една рекламна платформа',
                    'Имейл маркетинг: До 2 кампании месечно.',
                    'Базови автоматизации след запитване',
                    'Оптимизация на конверсиите',
                    'Подробен месечен отчет и препоръки',
                ],
                'monthly_title' => '',
                'monthly_items' => [],
            ],
            [
                'name' => 'Enterprise Партньорство',
                'badge' => '',
                'highlighted' => false,
                'audience' => 'Получавате маркетингов партньор, който изгражда и управлява стратегията за растеж на бизнеса ви.',
                'prices' => ['от €600 / месец'],
                'deposit' => '',
                'year_total' => '',
                'upgrade_note' => '',
                'button' => 'Заявете разговор',
                // Кратък списък за картата (до 5 реда); пълният списък е в „Вижте всичко включено“.
                'card_items' => [
                    'Всичко от Pro Ускорение според нуждите ви',
                    'Индивидуална маркетингова стратегия',
                    'Няколко рекламни канала и AI видимост',
                    'CRM интеграции и автоматизации',
                    'Стратегически срещи и приоритетна комуникация',
                ],
                'build_title' => 'Включва според нуждите ви всичко от Pro Ускорение, плюс',
                'build_items' => [
                    'Индивидуална маркетингова стратегия',
                    'Управление на няколко рекламни канала',
                    'Разширено SEO и видимост в AI търсачки',
                    'Създаване на кампании и рекламни концепции',
                    'CRM интеграции и автоматизации',
                    'Имейл маркетинг и клиентски фунии',
                    'Оптимизация на продажбения процес',
                    'Анализ на резултатите и бизнес показателите',
                    'Стратегически срещи',
                    'Приоритетна комуникация',
                ],
                'monthly_title' => '',
                'monthly_items' => [],
            ],
        ],
        'compare_title' => 'Какво включва всеки пакет',
        'compare_note' => 'Какво точно влиза в Enterprise Партньорство, уточняваме в индивидуалната оферта според нуждите ви.',
        'compare' => [
            ['label' => 'Брандиране', 'values' => ['yes', 'yes', 'yes']],
            ['label' => 'Уебсайт', 'values' => ['yes', 'yes', 'yes']],
            ['label' => 'SEO', 'values' => ['Базово', 'Разширено', 'Пълно']],
            ['label' => 'Google профил', 'values' => ['yes', 'Да, с отзиви', 'yes']],
            ['label' => 'Съдържание месечно', 'values' => ['4', 'До 8', 'По мярка']],
            ['label' => 'Рекламни кампании', 'values' => ['no', '1 канал', 'Няколко канала']],
            ['label' => 'Имейл маркетинг', 'values' => ['no', 'До 2 кампании', 'По мярка']],
            ['label' => 'Автоматизации', 'values' => ['Базови', 'Разширени', 'Индивидуални']],
            ['label' => 'Отчет', 'values' => ['Месечен', 'Разширен', 'Стратегически']],
            ['label' => 'Работен капацитет на месец', 'values' => ['До 2 ч.', 'До 5 ч.', 'От 10 ч.']],
        ],
        'steps_title' => 'Как започваме',
        'steps' => [
            ['title' => 'Запитване', 'text' => 'Попълвате кратката форма по-долу или ни се обаждате.'],
            ['title' => 'Разговор', 'text' => 'Отговаряме до 1 работен ден и разбираме какво ви трябва.'],
            ['title' => 'Оферта и демо', 'text' => 'Получавате оферта с фиксирана цена и виждате демо на сайта.'],
            ['title' => 'Старт след съгласие', 'text' => 'С вашето съгласие започваме работа. Стандартният срок е от 1 до 2 седмици, а сайтът тръгва едва след вашето одобрение.'],
        ],
        'terms_title' => 'Условия, които знаете предварително',
        'terms' => [
            ['title' => 'Фиксирана цена', 'text' => 'Цената и това, което получавате, са записани в офертата.'],
            ['title' => 'Месечен абонамент', 'text' => 'Плащате месечен абонамент според избрания пакет. Core Изграждане е от €200 / месец, Pro Ускорение от €400 / месец, а Enterprise Партньорство от €600 / месец според индивидуалната оферта.'],
            ['title' => 'Годишно плащане с 2 месеца безплатно', 'text' => 'Годишният абонамент е €2 000 вместо €2 400 за Core Изграждане, €4 000 вместо €4 800 за Pro Ускорение и €6 000 вместо €7 200 за Enterprise Партньорство. Плаща се веднъж за 12 месеца.'],
            ['title' => 'Фиксирана абонаментна цена за 6 месеца', 'text' => 'Абонаментната цена е фиксирана за първите 6 месеца. След това може да се промени, като ви уведомяваме предварително. При годишно плащане цената важи за цялата платена година.'],
            ['title' => 'Реклама във Facebook и Instagram', 'text' => 'Бюджетът за реклама във Facebook и Instagram се плаща от вас директно на Meta. Ние следим рекламите и ви казваме какво носят.'],
            ['title' => 'Какво покрива месечната такса', 'text' => 'Настройваме и поддържаме хостинга, домейна и фирмените имейл адреси. Плюс техническа поддръжка, редовни архиви и месечен отчет. Съдържателните единици и маркетингът зависят от пакета.'],
            ['title' => 'Всичко е на ваше име', 'text' => 'Домейнът, профилите и достъпите са ваши от първия ден. Ако решите да си тръгнете, взимате всичко.'],
            ['title' => 'Срок', 'text' => 'Стандартно от 1 до 2 седмици за изграждане. Уточняваме срока в началото и го спазваме.'],
            ['title' => 'Честно за Google', 'text' => 'Не обещаваме позиция в Google. Отговаряме за работата си и ви даваме ясен месечен отчет какво се е променило.'],
        ],
        // Гаранцията под пакетите (собствениците, ноември 2026).
        'guarantee' => [
            'title' => 'Гаранция за връщане на парите',
            'text' => 'Ако 60 дни след пускането на сайта нямате трафик, връщаме парите, които сте платили.',
            'note' => 'Посещенията се измерват с Google Analytics, който настройваме при старта, и ги виждате и вие.',
        ],
        'faq_title' => 'Въпроси за цената и плащането',
        'faq_groups' => ['Цени и плащане'],
        'faq_questions' => ['За какво време се изпълнява един проект?', 'Ще видя ли сайта, преди да бъде пуснат?', 'Гарантирате ли първо място в Google?'],
        'call_title' => 'Предпочитате разговор?',
        'call_text' => 'Обадете се или ни пишете. Отговаряме до 1 работен ден.',
        'button' => 'Получете оферта',
    ],

    // Онлайн офертата /oferta/{token} (ADMIN-PLAN 2.1): страницата, към която води писмото с оферта. Цените и пакетът идват от снимката в client_offers, текстовете са тук.
    'online_offer' => [
        'days' => 60,
        'eyebrow' => 'Вашата оферта',
        'heading' => 'Предложение за :business',
        'lead' => 'Подготвено лично за :name. Същото като в писмото, на едно място.',
        'package_label' => 'Пакет',
        'monthly_label' => 'Месечен абонамент',
        'yearly_label' => 'При плащане за година напред',
        'per_month' => '/месец',
        'per_year' => '/година',
        'yearly_note' => '2 месеца безплатно',
        'valid_until' => 'Предложението е валидно до :date г.',
        'includes_title' => 'Какво включва',
        'steps_title' => 'Как започваме',
        'accept' => 'Приемам офертата',
        'accept_note' => 'Приемането не е плащане. Ще се свържем с вас, за да уточним следващата стъпка.',
        'question' => 'Имам въпрос',
        'question_label' => 'Вашият въпрос',
        'question_send' => 'Изпратете въпроса',
        'question_error' => 'Напишете въпроса си, моля.',
        'done_title' => 'Благодарим ви',
        'accepted_text' => 'Получихме, че приемате офертата. Ще се свържем с вас до един работен ден.',
        'asked_text' => 'Получихме въпроса ви. Отговаряме до един работен ден.',
        'expired_title' => 'Връзката към офертата е изтекла',
        'expired_text' => 'Тази връзка работи 60 дни. Свържете се с нас и ще подготвим актуална оферта.',
        'contact_button' => 'Свържете се с нас',
    ],

    // „Какво открихме в проверените сайтове“ (/izsledvane-na-saitove): текстовете около числата, които идват от App\Support\Seo\SiteStudy.
    // :n, :from, :to, :date, :min, :share се попълват в кода. Без тирета и без двоеточия.
    'site_study' => [
        'seo_title' => 'Какво открихме в проверените сайтове',
        'seo_description' => 'Най-честите проблеми по сайтовете според нашите автоматични проверки. Само общи числа от реални отчети, без имена на сайтове.',
        'title' => 'Какво открихме в проверените сайтове',
        'lead' => 'Обобщение на :n сайта, проверени автоматично :period. Показваме само общи числа и нито един сайт не е назован.',
        'period_same' => 'през :month',
        'period_range' => 'от :from до :to',
        'stat_sites' => 'проверени сайта',
        'stat_average' => 'средна обща оценка от 100',
        'stat_updated' => 'обновено',
        'top_title' => 'Най-честите проблеми',
        'top_text' => 'Дял от проверените сайтове, при които проверката намери поне една страница с проблема. Броим само грешки и предупреждения, без забележките.',
        'share_of' => ':share% от сайтовете',
        'areas_title' => 'Средна оценка по области',
        'areas_text' => 'Оценка от 0 до 100 за всяка област, средно за всички сайтове. По-висока оценка значи по-малко намерени проблеми. Не е позиция в Google.',
        'industry_title' => 'По браншове',
        'industry_text' => 'Само бранш с поне :min проверени сайта. Пет най-чести проблема за всеки.',
        'industry_sites' => ':n сайта',
        'method_title' => 'Как е направено',
        'method' => [
            'Данните идват от автоматичната ни безплатна проверка на сайт и от личните доклади, които подготвяме за бизнеси.',
            'За всеки сайт броим само последния му отчет. Сайт, проверен повече от веднъж, се брои веднъж.',
            'Проверката обхожда началната страница и ограничен брой други страници. Търси технически проблеми, липсващи заглавия и описания, данни за Google и AI търсене, местни данни и проследяване.',
            'Сайтът има проблема, когато проверката е намерила поне една страница с него. Не броим колко страници са засегнати.',
            'Проверката е автоматична и вижда само публичните страници. Не е оценка на сайта като цяло и не показва позиции в Google.',
            'Сайтовете не са случайна извадка. Това са сайтове на хора, които са пуснали проверка, и на бизнеси, до които сме стигнали. Числата не описват всички сайтове в България.',
            'Не публикуваме имена, адреси на сайтове или данни за собственици. Процентите са закръглени до цяло число.',
            'Страницата се обновява най-много веднъж на ден. Последно обновена на :date.',
        ],
        'cta_title' => 'Проверете и вашия сайт',
        'cta_text' => 'Същата проверка е безплатна. Въвеждате адреса и имейл и получавате отчет по същите области.',
        'cta_button' => 'Проверете сайта си',
        'dataset_description' => 'Общи числа от автоматични проверки на сайтове на малки бизнеси: най-чести проблеми, средна оценка по области и дял на сайтовете с проблема. Без имена и адреси на сайтове.',
    ],

    // Тематични центрове на блога (темите на сайта): всяка категория е център с кратко въведение, „Започнете оттук“ и връзка към услугата.
    // Ключът е българският slug на категорията, в двата езика. `start` са български slug-ове на статии (на английски се показва същата статия,
    // ако има английски текст), липсващите се допълват с най-старите статии на категорията. `service` е ключ от service_pages или `packages`.
    // Без цифри за резултати, без обещани позиции и без цени. Заглавията на страницата се мерят в пиксели (Snippet), вж. SeoAuditTest.
    'blog_hubs' => [
        'sajtove' => [
            'seo_title' => 'Сайт за малък бизнес, съвети и статии',
            'seo_description' => 'Какво трябва да има сайтът на малкия бизнес, как се подготвя поръчка и къде клиентите се отказват. Практични статии.',
            'lead' => 'Всичко за сайта, който носи запитвания на малкия бизнес.',
            'intro' => [
                'Сайтът е мястото, където клиентът решава дали да ви се обади. Тук събираме какво трябва да има той, как да подготвите поръчката и какво да проверите, преди да платите на когото и да било.',
                'Статиите са за собственици на салони, ресторанти, сервизи и магазини. Говорим за страници, форми, снимки, домейн и текстове, без жаргон и с прости примери.',
                'Ако четете за първи път, започнете от трите статии по-долу. След тях списъкът е подреден от най-новите към по-старите.',
            ],
            'start_title' => 'Започнете оттук',
            'start' => ['kakvo-tryabva-da-ima-saytat-na-malak-biznes', 'kolko-struva-sait-za-malak-biznes-2026', 'kakvo-da-podgotvite-predi-da-porachate-sayt'],
            'service' => 'website',
            'service_text' => 'Ако предпочитате сайтът да се грижи за себе си, вижте как го правим при нас.',
        ],
        'google-i-ai-tarsene' => [
            'seo_title' => 'Видимост в Google и ChatGPT, статии',
            'seo_description' => 'Как клиентите ви намират в Google, ChatGPT и другите AI асистенти. Google профил, отзиви, GEO и SEO, обяснени просто.',
            'lead' => 'Как да ви намират в Google, ChatGPT и другите AI асистенти.',
            'intro' => [
                'Все повече хора питат Google, ChatGPT и други асистенти кой да ги обслужи. Тази тема събира как да сте сред отговорите, а не само сред сините връзки.',
                'Пишем за Google профила на фирмата, отзивите, местното търсене, GEO и SEO. Всяко обяснение е за собственик на бизнес, не за специалист, и завършва със стъпка, която можете да направите сами.',
                'Не обещаваме позиции, защото никой не може да ги гарантира. Показваме какво се проверява и как да го следите.',
            ],
            'start_title' => 'Започнете оттук',
            'start' => ['kakvo-e-geo', 'profil-v-google-business-kak-da-go-popalnite', 'gotov-li-e-saytat-vi-za-ai-asistentite'],
            'service' => 'seo',
            'service_text' => 'Ако искате да го направим заедно, вижте как работим по SEO и видимост в AI.',
        ],
        'imeyl-kampanii' => [
            'seo_title' => 'Имейл кампании за малък бизнес, статии',
            'seo_description' => 'Как да събирате имейли, да пишете писма, които се отварят, и да връщате клиенти с автоматични съобщения.',
            'lead' => 'Имейлът е канал, който принадлежи изцяло на вас.',
            'intro' => [
                'Имейлът е един от малкото канали, които са изцяло ваши. Адресите на клиентите ви не зависят от алгоритъм или от цената на клик.',
                'Тук са статиите за това как се събират адреси, какво се пише в първото писмо, как се подрежда списъкът и кога имейлът става досаден. Има и конкретни автоматични писма за онлайн магазини.',
                'Започнете от трите статии по-долу, после преминете към останалите по дата.',
            ],
            'start_title' => 'Започнете оттук',
            'start' => ['zashto-da-sabirate-imeyli-ot-klientite-si', 'imeyl-za-dobre-doshli', 'segmentirane-na-imeyl-spisak'],
            'service' => 'email',
            'service_text' => 'Ако не искате да пишете и пращате писмата сами, вижте как го правим при нас.',
        ],
        'poddrazhka-i-sigurnost' => [
            'seo_title' => 'Поддръжка и сигурност на сайта, статии',
            'seo_description' => 'Какво да проверявате в сайта всеки месец, как се пази от загуби и как да разберете дали ви носи клиенти.',
            'lead' => 'Проверките, които пазят сайта работещ и клиентите ви в досег с вас.',
            'intro' => [
                'Сайтът не е свършена работа в деня, в който е пуснат. Домейнът изтича, формата спира да праща, копията се забравят и един ден клиентът пише, а вие не получавате нищо.',
                'Тук са проверките, които си струва да правите редовно, с прости обяснения за хостинг, HTTPS, резервни копия и бързина на зареждане.',
                'Ако не искате да ги следите сами, това е част от поддръжката, която предлагаме.',
            ],
            'start_title' => 'Започнете оттук',
            'start' => ['kakvo-da-proveryavate-v-sayta-si-vseki-mesets', 'kak-da-razberete-dali-saytat-vi-nosi-klienti', 'rezervni-kopia-na-sayta-kolko-chesto'],
            'service' => 'support',
            'service_text' => 'Ако искате някой да следи това вместо вас, вижте нашата поддръжка и хостинг.',
        ],
        'onlayn-targoviya' => [
            'seo_title' => 'Онлайн магазин, статии и съвети',
            'seo_description' => 'Как да подготвите онлайн магазина за Google Shopping, да намалите изоставените колички и да вдигнете средната поръчка.',
            'lead' => 'Какво да подредите в онлайн магазина, за да купуват повече хора.',
            'intro' => [
                'Онлайн магазинът губи клиенти на много малки места, като цената на доставката, изоставената количка или снимка, която не убеждава.',
                'Събираме какво се променя в Google Shopping, как се подготвя магазинът за него, как се плаща и какви имейли връщат купувачите.',
                'Тук няма обещани проценти, защото всеки магазин е различен. Започнете от трите статии по-долу.',
            ],
            'start_title' => 'Започнете оттук',
            'start' => ['google-shopping-idva-v-balgaria-podgotovka-na-magazina', 'izostaveni-kolichki-v-onlayn-magazin', 'kak-da-vdignete-srednata-porachka'],
            'service' => 'shopping',
            'service_text' => 'Ако магазинът ви трябва да е готов за Google Shopping, вижте как го подготвяме.',
        ],
        'platena-reklama' => [
            'seo_title' => 'Платена реклама в Google и Meta, статии',
            'seo_description' => 'Кога реклами в Google и Meta се изплащат на местен бизнес, как се пестят пари с минус думи и откъде идват клиентите.',
            'lead' => 'Как да не изгаряте рекламен бюджет напразно.',
            'intro' => [
                'Платената реклама може да доведе клиенти бързо, но също толкова бързо изгаря бюджет, ако целта, сайтът и следенето не са наред.',
                'Сравняваме Google Ads и Meta за местен бизнес и обясняваме минус думите, UTM връзките и автоматичните настройки, които платформите включват по подразбиране.',
                'Не обещаваме резултат за вашата реклама. Показваме какво да проверите, преди да дадете бюджет, и как да го следите.',
            ],
            'start_title' => 'Започнете оттук',
            'start' => ['google-ads-ili-meta-ads-za-mesten-biznes', 'minus-dumi-v-google-ads-za-mesten-biznes', 'utm-vrazki-za-publikatsii-i-otkade-idvat-posetitelite'],
            'service' => 'packages',
            'service_text' => 'Платените реклами са част от пакетите ни. Вижте какво включва всеки.',
        ],
    ],

    // „Прочетете още“ на страниците, които не са услуга или бранш: ключ = име на маршрута, стойност = български slug на категория в блога.
    'blog_read_more' => [
        'packages' => 'sajtove',
        'site-check' => 'poddrazhka-i-sigurnost',
    ],

    /*
    | Абонаментен модел. `catalog` = legacy (сегашните пакети, по подразбиране) или 2027 (плановете от таблицата `plans`, само в дизайн Г).
    | Не включвайте 2027 в production, преди условията и останалите страници да са готови (SUBSCRIPTION-OPEN-QUESTIONS.md).
    */
    'catalog' => env('CREATIUM_CATALOG', 'legacy'),
    // Стартовата оферта за първите 10: само за преглед на макета, никога в production.
    'launch_offer' => (bool) env('CREATIUM_LAUNCH_OFFER', false),
    // Начало на кампанията за отчета „Първите 10“ (Y-m-d). Празно = няма зададено начало.
    'campaign_start' => env('CREATIUM_CAMPAIGN_START'),

    'subscription' => [
        'deck' => [
            'page_title' => 'Презентация на Creatium Lab',
            'draft' => 'Проект за преглед',
            'cover_title' => 'Фирмен сайт от :min_monthly на месец',
            'cover_lead' => 'Покажете услугите и работата си. Помогнете на клиентите да се свържат с вас още от телефона си.',
            'cover_term' => 'При месечно плащане за :term месеца общо от :min_total.',
            'need_k' => 'Клиентът',
            'need_title' => 'Какво търси клиентът ви',
            'need' => [['title' => 'Клиентът търси услуга', 'text' => 'Покажете къде работите и какво предлагате.'], ['title' => 'Сравнява изпълнители', 'text' => 'Дайте му реални проекти и снимки.'], ['title' => 'Иска да се свърже', 'text' => 'Видим телефон или форма с най-важните въпроси.']],
            'path_k' => 'Пътят',
            'path_title' => 'Как клиентът стига до вас',
            'path_center' => 'Вашият сайт',
            'path' => ['Намира услугата', 'Вижда пример', 'Избира как да се свърже', 'Изпраща запитване'],
            'compare_k' => 'Сравнение',
            'compare_title' => 'Какво се различава между плановете',
            'compare_all' => 'Всяка услуга от Start е включена и в Business и Pro.',
            'separate_title' => 'Какво се договаря отделно',
            'scope_k' => 'Обхват',
            'scope_title' => 'Какво получавате с всеки план',
            'scope_all' => 'Във всеки стандартен план',
            'scope_pending' => 'Обхватът предстои да бъде потвърден',
            'work_k' => 'Реални проекти',
            'work_title' => 'Два сайта, които можете да отворите',
            'work_button' => 'Вижте проекта',
            'work' => ['pokrivi-burgas' => ['name' => 'Покриви Бургас', 'text' => 'Посетителят разглежда завършени обекти и може да изпрати снимки със заявката си за оглед.'], 'lasepro' => ['name' => 'LasePro', 'text' => 'Снимки преди и след показват какво може да се почисти с лазер. Посетителят може да се свърже с екипа от същата страница.']],
            'steps_k' => 'Работа по проекта',
            'steps_title' => 'Четири стъпки',
            'steps' => [['title' => 'Разговор и обхват', 'text' => 'Уточняваме услугите ви, клиентите и какво трябва да прави сайтът.'], ['title' => 'Оферта и материали', 'text' => 'Получавате писмена оферта и ни изпращате снимки и информация.'], ['title' => 'Изработка и преглед', 'text' => 'Изработваме сайта, вие го преглеждате и нанасяме корекции.'], ['title' => 'Пускане и поддръжка', 'text' => 'Пускаме сайта и се грижим за хостинга и поддръжката.']],
            'price_k' => 'Цени',
            'price_title' => 'Изберете план и начин на плащане',
            'monthly' => 'На месец',
            'term_total' => 'Общо за :term месечни вноски',
            'or' => 'или',
            'yearly' => 'При годишно предплащане',
            'buyout' => 'Откупуване по избор',
            'custom' => 'индивидуална оферта за по-голям обхват',
            'from' => 'от',
            'demos_k' => 'Демонстрации',
            'demos_title' => 'Примерни сайтове по браншове',
            'demos_text' => 'Показват какво може да прави един сайт. Не са клиенти.',
            'demo' => 'Демо',
            'buyout_k' => 'Откупуване',
            'buyout_title' => 'Какво получавате при откупуване?',
            'buyout_text' => 'Откупуването е по избор. В офертата уточняваме кои файлове, данни и права се предават и какво ще е необходимо за преместване на сайта.',
            'team' => 'С кого работите',
            'contact_k' => 'Следваща стъпка',
            'contact_title' => 'Разкажете ни за бизнеса си',
            'contact_text' => 'Напишете какво предлагате и къде работите.',
            'contact_button' => 'Изпратете запитване',
            'site' => 'Сайт',
            'email' => 'Имейл',
            'phone' => 'Телефон',
            'projects_path' => '/proekti/',
            'contact_path' => '/kontakti',
        ],
        'seo_title' => 'Изработка на сайт на абонамент от :price',
        'service_title' => 'Как работи абонаментът',
        'service_text' => 'Изработката на сайта не се плаща наведнъж. Плащате месечен абонамент от :price, в който влизат хостингът, сигурността, поддръжката и основното техническо SEO. Минималният срок е :months месеца.',
        'cost_title' => 'Колко струва сайт за малък бизнес',
        'cost_text' => 'От :price на месец без първоначална такса. Сметнете общата сума за 12, 24 или 36 месеца, с откупуване или без.',
        'cost_button' => 'Сметнете сумата',
        'cost_examples' => 'Примерни сайтове по бранш',
        'hero_terms' => 'Start, минимален срок :months месеца, общо :total при месечно плащане.',
        'hero_buyout' => 'Откупуване по избор след срока за :price.',
        'cards_title' => 'Кой сайт е подходящ за вашия бизнес?',
        'calc_first' => 'Първа вноска',
        'calc_separate' => 'Отделно се плащат домейнът, рекламният бюджет и платените услуги на трети страни.',
        'launch_offer' => 'Първите 10 бизнеса с годишен план получават преглед на присъствието си в Google и три конкретни препоръки за сайта.',
        'project_button' => 'Вижте проекта',
        'projects' => [
            'pokrivi-burgas' => 'Клиентът разглежда завършени обекти и изпраща снимки на покрива си със заявката за оглед.',
            'lasepro' => 'Снимките преди и след показват какво може да се почисти с лазер. Посетителят може да се свърже с екипа от същата страница.',
        ],
        'form_plan' => 'Пакет',
        'form_unsure' => 'Не знам кой план да избера',
        'form_billing' => 'Плащане',
        'form_about' => 'С какво се занимава бизнесът ви?',
        'form_contact' => 'Достатъчен е имейл или телефон.',
        'form_contact_error' => 'Моля, оставете имейл или телефон.',
        'form_about_error' => 'Моля, напишете накратко с какво се занимава бизнесът ви.',
        'form_success' => 'Получихме запитването ви. Ще се свържем с вас, за да уточним какво трябва да прави сайтът.',
        'form_error' => 'Запитването не беше записано. Данните ви са запазени във формата, опитайте отново.',
        'hero_title' => 'Фирмен сайт от :price на месец',
        'hero_accent' => 'от :price на месец',
        'hero_lead' => 'Покажете услугите си, завършените обекти и лесен начин за връзка. Ние изработваме сайта и се грижим за хостинга и техническата поддръжка.',
        'hero_packages' => 'Вижте пакетите',
        'hero_projects' => 'Вижте реални проекти',
        'hero_check' => 'Вече имате сайт? Проверете го безплатно',
        'home_step' => 'Свързваме домейна и настройваме Google Analytics 4 и Google Search Console. Хостингът и поддръжката са част от абонамента.',
        'meta_description' => 'Професионален уебсайт от :price на месец с включени хостинг, поддръжка и техническо SEO. Сравнете пакетите и възможностите за откупуване.',
        'kick' => 'Пакети',
        'title' => 'Изработка на уебсайт на месечен абонамент',
        'lead' => 'Без първоначална такса. Първата вноска е при подписване. Минимален срок :months месеца. Домейнът остава ваш.',
        'monthly' => 'Месечно',
        'yearly' => 'Годишно',
        'billing' => 'Плащане',
        'yearly_note' => '2 месеца отстъпка при годишно предплащане',
        'per_month' => '/месец',
        'per_year' => '/година',
        'recommended' => 'Препоръчан',
        'term_total' => 'Общо за :months месеца',
        'buyout_line' => 'Откупуване след :months месеца за :price',
        'included' => 'Включено',
        'limits' => 'Обхват и лимити',
        'limits_pending' => 'Точният обхват се записва в офертата, преди да се съгласите.',
        // Услугите и лимитите идват от плановете (таблица `plans`). Тук са само общите надписи.
        'all_from' => 'Всичко от :plan',
        'not_included_title' => 'Не е включено автоматично',
        'not_included' => [
            'Регистрация и подновяване на домейн',
            'Рекламен бюджет',
            'Управление на рекламни кампании',
            'Платени външни лицензи',
            'Самостоятелни имейл кутии',
            'Онлайн магазин',
            'Онлайн разплащания',
            'CRM и външни API интеграции',
            'Професионална фотография',
            'Професионален превод',
            'Индивидуална софтуерна разработка',
        ],
        'rules_title' => 'Правила за редакциите и обхвата',
        'rules_draft' => 'Проект за одобрение',
        'rules' => [
            'Неизползваните минути не се прехвърлят.',
            'Месечните редакции са за съществуващо съдържание.',
            'Нови функционалности се оферират отделно.',
            'Отстраняването на наши технически дефекти не изразходва минутите за редакции.',
            'Редовната SEO статия в Pro е отделна от минутите за редакции.',
            'Не обещаваме позиции, трафик или продажби.',
            'Препращането на имейл не е самостоятелна поща.',
        ],
        'email' => 'Настройка на фирмен имейл с препращане, когато е технически възможно',
        'email_row' => 'Фирмен имейл с препращане',
        'email_note' => 'Препращането става през Cloudflare Email Routing. Не включва пощенска кутия, изходяща поща (SMTP) или платени имейл услуги.',
        'choose' => 'Изберете :plan',
        'custom' => 'Индивидуална оферта',
        'custom_text' => 'Индивидуална оферта според обхвата. Цената и условията са записани в офертата.',
        'custom_button' => 'Поискайте оферта',
        'calc_kick' => 'Калкулатор',
        'calc_title' => 'Колко ще ми струва сайтът?',
        'calc_plan' => 'Пакет',
        'calc_period' => 'Период',
        'calc_months' => ':months месеца',
        'calc_end' => 'След минималния срок',
        'calc_continue' => 'Продължавам абонамента',
        'calc_buyout' => 'Откупувам сайта',
        'calc_subscription' => 'Абонаментни плащания',
        'calc_saving' => 'Спестено с годишно предплащане',
        'calc_buyout_price' => 'Цена за откупуване',
        'calc_total' => 'Обща прогнозна сума',
        'calc_after_buyout' => 'Откупуване след :months месеца. От този момент абонаментни вноски не се броят. Бъдещият хостинг и поддръжка не са включени в сметката.',
        'calc_stays' => 'Сумата е за :months месеца абонамент.',
        'calc_custom' => 'За Enterprise няма предварителна цена. Изпратете запитване и ще получите оферта.',
        'calc_estimate' => 'Сметката е ориентировъчна. Обвързваща е писмената оферта.',
        'compare_kick' => 'Сравнение',
        'compare_title' => 'Сравнете пакетите',
        'row_monthly' => 'Месечно',
        'row_yearly' => 'Годишно',
        'row_term' => 'Минимален срок',
        'row_buyout' => 'Откупуване',
        'yes' => 'Да',
        'no' => 'Не',
        'in_offer' => 'по оферта',
        'extra_kick' => 'Допълнителни разходи',
        'extra_title' => 'Какво не е в месечната цена',
        'extra' => [
            ['title' => 'Домейн', 'text' => 'Плаща се от вас и остава ваш.'],
            ['title' => 'Рекламен бюджет', 'text' => 'Парите за реклама се плащат отделно и директно на рекламната платформа.'],
            ['title' => 'Отделни услуги', 'text' => 'Мониторинг на сайт за €29 на месец и поправка на проблемите от проверката за €190 не са част от пакетите.'],
            ['title' => 'След откупуване', 'text' => 'Хостингът и поддръжката след откупуването не са включени в цената за откупуване.'],
        ],
        'faq_kick' => 'Преди да решите',
        'faq_title' => 'Въпроси за абонамента',
        'faq' => [
            ['q' => 'Какво получавам за :price на месец?', 'a' => 'Уебсайт, който създаваме и поддържаме, с хостинг, сигурност, техническа поддръжка и основно техническо SEO. Обхватът зависи от плана и е описан по-горе.'],
            ['q' => 'Защо няма първоначална такса?', 'a' => 'Изработката се покрива от месечните вноски. Затова минималният срок е :months месеца. Първата вноска е при подписване.'],
            ['q' => 'Какво се случва след :months месеца?', 'a' => 'Абонаментът продължава месец за месец и се прекратява с 30 дни предизвестие. Можете и да откупите сайта.'],
            ['q' => 'Мога ли да откупя сайта си?', 'a' => 'Да, след минималния срок. Цената за откупуване за всеки стандартен пакет е посочена по-горе.'],
            ['q' => 'Какво получавам при откупуване?', 'a' => 'Предаването става до 10 работни дни след плащането. Какво точно се предава е описано в договора. Бъдещият хостинг и поддръжка не са включени.'],
            ['q' => 'На кого принадлежи домейнът?', 'a' => 'На вас. Домейнът се плаща от вас и остава ваша собственост.'],
            ['q' => 'Какво става, ако прекратя абонамента?', 'a' => 'След минималния срок прекратявате с 30 дни предизвестие. Домейнът остава ваш. Хостингът е включен, докато абонаментът е активен.'],
            ['q' => 'Какви допълнителни разходи има?', 'a' => 'Домейнът, рекламният бюджет и платените услуги на трети страни. Мониторингът и поправките след проверка на сайт са отделни услуги.'],
            ['q' => 'Гарантирате ли посещения в Google?', 'a' => 'Не. Не обещаваме определен органичен трафик.'],
            ['q' => 'Мога ли да сменя пакета си?', 'a' => 'Пишете ни. Възможността и условията за смяна се уговарят писмено.'],
        ],
    ],
];
