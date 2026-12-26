<?php

namespace App\Support\Outreach;

use App\Models\OutreachProspect;
use App\Support\SiteCheck\SiteAudit;

/**
 * Личното първо писмо и напомнянето от шаблони, без API и без разходи. Текстовете са в config/outreach_letters.php (български и английски):
 * теми, начални изречения, формулировки за всяка находка, подсказки по бранш, затварящи изречения и напомняния.
 *
 * Изборът е определен от номера на бизнеса (crc32 на номера и името на частта): едно и също писмо при всяко преначертаване, а различните
 * бизнеси получават различни комбинации (еднаквите масови писма са знак за спам). Находките са най-много три, най-конкретните: първо тези от
 * личния доклад (SiteReports), после от проверката на сайта (findings). Подсказката по бранш е само когато бранш е известен, градът само
 * когато е известен. Всичко минава през LetterValidator (тестът LetterVariantsTest го проверява за всяка част и всяка комбинация).
 */
class LetterVariants
{
    /** Други ключове от доклада и обхождането, които се четат като същата находка. */
    public const KEY_ALIASES = [
        'no_title' => 'title', 'title_length' => 'title_weak', 'no_description' => 'description', 'description_length' => 'description_weak',
        'no_h1' => 'h1', 'multiple_h1' => 'h1', 'images_no_alt' => 'alt', 'no_schema' => 'schema', 'schema_no_org' => 'schema',
        'slow_pages' => 'speed', 'speedpsi' => 'speed', 'local_no_address' => 'local', 'local_no_hours' => 'local', 'local_no_map' => 'local',
        'trust_no_contact' => 'contact', 'trust_no_privacy' => 'privacy', 'no_og' => 'og',
    ];

    /** Началото на заглавието на находка от SiteChecker (така се пази в findings) към ключа ѝ. */
    private const FINDING_TITLES = [
        'Сайтът не се отваря' => 'down', 'Сайтът не работи през HTTPS' => 'https', 'Адресът с http' => 'http_redirect', 'Сървърът отговаря' => 'speed',
        'Няма заглавие за Google' => 'title', 'Заглавието за Google' => 'title_weak', 'Няма описание за Google' => 'description',
        'Описанието за Google' => 'description_weak', 'Няма основно заглавие' => 'h1', 'Няколко основни заглавия' => 'h1',
        'Не е настроен за телефон' => 'viewport', 'Сайтът е скрит от Google' => 'indexing', 'AI асистентите са спрени' => 'ai',
        'Няма карта на сайта' => 'sitemap', 'Няма данни за бизнеса' => 'schema', 'Не е настроено как изглежда при споделяне' => 'og',
        'Няма телефон за обаждане' => 'tel', 'Снимки без описание' => 'alt',
    ];

    /**
     * Как се оправя находката: една практична стъпка, която собственикът може да направи сам или да предаде на човека си. Търси се по заглавието,
     * което стои в писмото (вариантите или FINDING_TEXTS). Null за текст, който не познаваме, защото не измисляме съвет.
     */
    public static function fix(string $headline, string $language): ?string
    {
        $data = self::data($language);
        $clean = fn (string $text) => mb_strtolower(rtrim(trim($text), '.'));
        $headline = $clean($headline);
        foreach ($data['findings'] as $key => $variants) {
            foreach ($variants as $variant) {
                if ($clean($variant[0]) === $headline) {
                    return $data['fixes'][$key] ?? null;
                }
            }
        }
        foreach (OutreachProspect::findingHeadlines($language) as $prefix => $title) {
            if (str_starts_with($headline, $clean(explode(':s', $title)[0]))) {
                return $data['fixes'][self::keyFromTitle($prefix)] ?? null;
            }
        }

        return null;
    }

    /** Реда на конкретност: най-видимото за клиента е първо. Непознатите ключове са последни. */
    private const PRIORITY = [
        'down', 'indexing', 'https', 'ai', 'speed', 'viewport', 'tel', 'title', 'description', 'schema', 'local', 'contact', 'broken_pages',
        'mixed_content', 'http_redirect', 'title_weak', 'description_weak', 'h1', 'og', 'alt', 'images_heavy', 'thin_pages', 'sitemap',
        'broken_resources', 'privacy',
    ];

    /** Видът бизнес (outreach_prospects.industry) към слуга на подсказката. */
    private const INDUSTRIES = [
        'restaurant' => 'restorant', 'cafe' => 'restorant', 'bar' => 'restorant',
        'hotel' => 'kashta-za-gosti', 'guest_house' => 'kashta-za-gosti', 'guest house' => 'kashta-za-gosti', 'guesthouse' => 'kashta-za-gosti',
        'beauty' => 'salon', 'beauty salon' => 'salon', 'hairdresser' => 'salon', 'salon' => 'salon',
        'fitness' => 'fitnes', 'gym' => 'fitnes',
        'dentist' => 'dentalen-centar', 'dental' => 'dentalen-centar',
        'lawyer' => 'advokatska-kantora', 'law' => 'advokatska-kantora', 'solicitor' => 'advokatska-kantora',
        'car_repair' => 'avtoservis', 'car repair' => 'avtoservis',
        'builder' => 'pokrivi', 'roofer' => 'pokrivi', 'roofing' => 'pokrivi', 'roofing contractor' => 'pokrivi',
        'real_estate' => 'nedvizhimi-imoti', 'real estate' => 'nedvizhimi-imoti', 'real estate agent' => 'nedvizhimi-imoti', 'estate_agent' => 'nedvizhimi-imoti',
        'shop' => 'onlain-magazin', 'online_shop' => 'onlain-magazin', 'online shop' => 'onlain-magazin', 'ecommerce' => 'onlain-magazin', 'store' => 'onlain-magazin',
    ];

    /** Под тази дължина (минимумът на LetterValidator е 60) писмото получава допълнение. */
    private const MIN_WORDS = 66;

    // ---------------------------------------------------------------- данни и избор

    /** @return array<string, mixed> */
    public static function data(string $language): array
    {
        return (array) config('outreach_letters.' . ($language === 'en' ? 'en' : 'bg'));
    }

    private static function hash(OutreachProspect $prospect, string $slot): int
    {
        return crc32((string) ($prospect->id ?: 'p' . mb_strtolower((string) $prospect->email)) . '|' . $slot);
    }

    /** @param list<mixed> $list */
    private static function pick(array $list, OutreachProspect $prospect, string $slot): mixed
    {
        return $list === [] ? null : $list[self::hash($prospect, $slot) % count($list)];
    }

    /** Слугът на подсказката по бранш или null, когато бранш не е известен. */
    public static function industry(OutreachProspect $prospect): ?string
    {
        return self::INDUSTRIES[mb_strtolower(trim((string) $prospect->industry))] ?? null;
    }

    /** Ключът на находка: от доклада (key) или от заглавието в findings. */
    public static function canonicalKey(?string $key): ?string
    {
        return $key === null || $key === '' ? null : (self::KEY_ALIASES[$key] ?? $key);
    }

    private static function keyFromTitle(string $title): ?string
    {
        foreach (self::FINDING_TITLES as $prefix => $key) {
            if (str_starts_with($title, $prefix)) {
                return $key;
            }
        }

        return null;
    }

    /** Попълва заместителите. {sender} без име се маха. @param array<string, string> $vars */
    public static function render(string $text, array $vars): string
    {
        $map = [];
        foreach ($vars as $key => $value) {
            $map['{' . $key . '}'] = $value;
        }
        $text = strtr($text, $map);

        return trim(preg_replace('/ {2,}/u', ' ', str_replace(' ,', ',', $text)));
    }

    /** @return array<string, string> */
    public static function variables(OutreachProspect $prospect, string $language, string $sender = ''): array
    {
        $host = (string) SiteReports::domain($prospect);
        $city = trim((string) $prospect->city);
        $in = $language === 'en' ? 'in ' : (preg_match('/^[вфВФ]/u', $city) ? 'във ' : 'в ');
        $query = $language === 'en' ? Markets::query($prospect->country ?: 'gb', (string) $prospect->industry) : (BusinessSearch::CATEGORIES[$prospect->industry]['query'] ?? null);
        $data = self::data($language);
        $with = $query && $city !== '';

        return [
            'business' => (string) ($prospect->company ?: $host),
            'site' => $host,
            'city' => $city,
            'in_city' => $city !== '' ? $in . $city : '',
            'sender' => $sender,
            'search' => self::render($data[$with ? 'search_with_city' : 'search_without_city'], ['query' => (string) $query, 'city' => $city]),
            'search_phrase' => self::render($data[$with ? 'search_phrase_with_city' : 'search_phrase_without_city'], ['query' => (string) $query, 'city' => $city]),
        ];
    }

    // ---------------------------------------------------------------- находки

    /**
     * Най-много $max конкретни находки за писмото: първо от личния доклад (най-видимото за клиента преди останалото), после от проверката на
     * сайта. Всяка е ['key' => ключ на формулировките или null, 'severity', 'title', 'detail'] със суровия текст за непознатите.
     * Само известните (с формулировки) влизат, а ако няма нито една, остават непознатите на български (както в старото писмо).
     *
     * @return list<array{key: ?string, severity: string, title: string, detail: string}>
     */
    public static function findings(OutreachProspect $prospect, ?int $max = null): array
    {
        $max ??= max(1, (int) config('creatium.outreach.letters.max_facts', 3));
        $english = $prospect->mailLanguage() === 'en';
        $known = array_keys(self::data($prospect->mailLanguage())['findings']);

        $fromReport = [];
        if (SiteReports::has($prospect)) {
            foreach (SiteAudit::items($prospect->site_report + ['reachable' => true]) as $item) {
                if (($item['severity'] ?? 'warning') !== 'notice') {
                    $fromReport[] = ['key' => self::canonicalKey($item['key'] ?? null), 'severity' => (string) $item['severity'], 'title' => (string) $item['title'], 'detail' => (string) ($item['detail'] ?? '')];
                }
            }
        }
        $fromChecks = [];
        foreach ((array) $prospect->findings as $finding) {
            $title = (string) ($finding['title'] ?? '');
            $fromChecks[] = ['key' => self::keyFromTitle($title), 'severity' => ($finding['status'] ?? 'warn') === 'fail' ? 'error' : 'warning', 'title' => $title, 'detail' => (string) ($finding['detail'] ?? '')];
        }

        $order = fn (array $list) => collect($list)->sortBy([
            fn ($a, $b) => ($a['severity'] === 'error' ? 0 : 1) <=> ($b['severity'] === 'error' ? 0 : 1),
            fn ($a, $b) => (array_search($a['key'], self::PRIORITY, true) === false ? 99 : array_search($a['key'], self::PRIORITY, true))
                <=> (array_search($b['key'], self::PRIORITY, true) === false ? 99 : array_search($b['key'], self::PRIORITY, true)),
        ])->values()->all();

        $picked = [];
        $seen = [];
        foreach ([$order($fromReport), $order($fromChecks)] as $group) {
            foreach ($group as $item) {
                if (count($picked) >= $max) {
                    break 2;
                }
                if ($item['key'] !== null && in_array($item['key'], $known, true) && ! isset($seen[$item['key']])) {
                    $seen[$item['key']] = true;
                    $picked[] = $item;
                }
            }
        }
        if ($picked === [] && ! $english) {
            foreach (array_merge($fromReport, $fromChecks) as $item) {
                if (count($picked) >= $max) {
                    break;
                }
                if (trim($item['title']) !== '') {
                    $picked[] = ['key' => null] + $item;
                }
            }
        }

        return $picked;
    }

    /** Редът в писмото за една находка: [заглавие, въздействие] от избраната формулировка. @return array{0: string, 1: string} */
    private static function sentence(OutreachProspect $prospect, array $finding): array
    {
        if ($finding['key'] === null) {
            $first = preg_split('/(?<=[.!?])\s/u', trim($finding['detail']))[0] ?? '';

            return [rtrim(trim($finding['title']), '.') . '.', $first];
        }
        $options = self::data($prospect->mailLanguage())['findings'][$finding['key']];

        return self::pick($options, $prospect, 'finding.' . $finding['key']);
    }

    // ---------------------------------------------------------------- писмата

    /**
     * Темата и наблюдението на първото писмо или null, когато няма от какво да се напише (няма сайт, или не знаем нищо за него).
     * Наблюдението е в същия вид като suggestedObservation(): редовете с „– “ са находките.
     *
     * @return array{subject: string, observation: string}|null
     */
    public static function letter(OutreachProspect $prospect): ?array
    {
        $language = $prospect->mailLanguage();
        $data = self::data($language);
        if (! SiteReports::domain($prospect)) {
            return null;
        }
        $vars = self::variables($prospect, $language);
        $findings = self::findings($prospect);
        $hasReport = SiteReports::has($prospect);

        if ($findings === []) {
            // Сайтът е в ред само когато сме го проверили: личен доклад без проблеми или празен списък находки (null значи, че не е проверяван).
            $everything = array_merge(SiteReports::top($prospect, 1), (array) $prospect->findings);
            if ($everything !== [] || (! $hasReport && $prospect->findings !== [])) {
                return null;
            }
            $lines = [
                self::pick($data['clean_openings'], $prospect, 'opening'),
                self::pick($data['clean_bridges'], $prospect, 'bridge'),
                self::pick($data[$hasReport ? 'closings_report' : 'closings_check'], $prospect, 'closing'),
            ];

            return ['subject' => self::subject($prospect, $data['subjects_clean'], $data, $vars), 'observation' => self::render(implode("\n", $lines), $vars)];
        }

        $openings = array_values(array_filter($data['openings'], fn ($o) => $vars['city'] !== '' || ! str_contains($o, '{in_city}')));
        $lines = [self::pick($openings, $prospect, 'opening')];
        foreach ($findings as $finding) {
            [$title, $detail] = self::sentence($prospect, $finding);
            $lines[] = '– ' . $title . ' ' . $detail;
        }
        if ($slug = self::industry($prospect)) {
            if ($hook = self::pick($data['hooks'][$slug] ?? [], $prospect, 'hook')) {
                $lines[] = $hook;
            }
        }
        $closing = self::pick($data[$hasReport ? 'closings_report' : 'closings_check'], $prospect, 'closing');
        // Много кратко писмо (например една находка и без бранш) получава едно допълнение, за да остане над минимума с запас.
        if (self::words(self::render(implode("\n", array_merge($lines, [$closing])), $vars), $prospect) < self::MIN_WORDS) {
            $lines[] = self::pick($data['fillers'], $prospect, 'filler');
        }
        $lines[] = $closing;

        return ['subject' => self::subject($prospect, $data['subjects'], $data, $vars), 'observation' => self::render(implode("\n", $lines), $vars)];
    }

    /** Колко думи брои LetterValidator: името и сайтът на бизнеса са по една дума. */
    /** Колегиално писмо до българска агенция: какво открихме на сайта ѝ, без да продаваме. Null без находка. @return array{subject: string, observation: string}|null */
    public static function peerLetter(OutreachProspect $prospect): ?array
    {
        $findings = self::findings($prospect);
        if ($findings === [] || ! SiteReports::domain($prospect)) {
            return null;
        }
        $peer = (array) config('outreach_letters.peer');
        $lines = [$peer['opening']];
        foreach ($findings as $finding) {
            [$title, $detail] = self::sentence($prospect, $finding);
            $lines[] = '– ' . $title . ' ' . $detail;
        }
        $lines[] = $peer['closing'];
        $vars = self::variables($prospect, 'bg');
        $subject = self::render($peer['subject'], $vars);

        return ['subject' => mb_strlen($subject) <= 60 ? $subject : $peer['subject_short'], 'observation' => self::render(implode("\n", $lines), $vars)];
    }

    private static function words(string $text, OutreachProspect $prospect): int
    {
        foreach (LetterValidator::namesFor($prospect) as $name) {
            if (mb_strlen($name) >= 2) {
                $text = str_ireplace($name, 'Бизнесът', $text);
            }
        }

        return (int) preg_match_all('/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', $text);
    }

    /** Първата тема от списъка (започвайки от избраната), която се побира в позволената дължина. */
    private static function subject(OutreachProspect $prospect, array $list, array $data, array $vars): string
    {
        $max = (int) config('creatium.outreach.full_autopilot.subject_max', 60);
        $start = self::hash($prospect, 'subject');
        for ($i = 0, $n = count($list); $i < $n; $i++) {
            $subject = self::render($list[($start + $i) % $n], $vars);
            if (mb_strlen($subject) <= $max) {
                return $subject;
            }
        }

        return $data['subject_fallback'];
    }

    /**
     * Редовете на напомнянето (след 4 дни): един от кратките варианти, с датата на първото писмо и първата находка. Ред с находка се маха,
     * когато няма находка. Без цифри извън датата, без тирета и двоеточия.
     *
     * @return list<string>
     */
    public static function followUp(OutreachProspect $prospect, string $date): array
    {
        $language = $prospect->mailLanguage();
        $data = self::data($language);
        $vars = self::variables($prospect, $language);
        $first = self::findings($prospect, 1)[0] ?? null;
        $finding = $first ? rtrim(self::sentence($prospect, $first)[0], '.') : '';
        $vars += ['date' => $date, 'finding' => $finding];

        $lines = [];
        foreach (self::pick($data['followups'], $prospect, 'followup') as $line) {
            if ($finding === '' && str_contains($line, '{finding}')) {
                continue;
            }
            $lines[] = self::render($line, $vars);
        }

        return $lines;
    }

    /** Колко части има всеки списък, за екрана и тестовете. @return array<string, int> */
    public static function counts(string $language): array
    {
        $d = self::data($language);
        $phrasings = array_sum(array_map('count', $d['findings']));

        return [
            'subjects' => count($d['subjects']), 'openings' => count($d['openings']), 'finding_keys' => count($d['findings']), 'finding_sentences' => $phrasings,
            'hooks' => array_sum(array_map('count', $d['hooks'])), 'closings' => count($d['closings_report']) + count($d['closings_check']),
            'followups' => count($d['followups']),
        ];
    }
}
