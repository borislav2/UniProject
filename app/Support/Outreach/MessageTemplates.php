<?php

namespace App\Support\Outreach;

use App\Models\OutreachCall;
use App\Models\OutreachSetting;
use App\Models\Project;
use App\Models\User;
use App\Support\Phone;

/**
 * Кратки съобщения за Viber, WhatsApp и SMS (след разговор, пропуснато обаждане, проверка на сайта, сайт за бранша).
 * Шаблоните са редактируеми (outreach_settings, ключ message_templates, само промените), със стойности по подразбиране
 * на български и английски. Заместители: {name} {business} {link} {sender}. Приложението само се отваря с попълнения
 * текст: изпращането остава ръчно. Текстовете следват правилото на собствениците: без тирета и двоеточия
 * (освен във връзки и часове) и консултацията никога не е „безплатна“.
 */
class MessageTemplates
{
    public const PLACEHOLDERS = ['name', 'business', 'link', 'sender'];

    /** Ключ => [етикет, вид връзка]: home = сайтът, check = безплатната проверка, industry = сайтът за бранша на бизнеса. */
    public const KEYS = [
        'first_contact' => ['Първи контакт', 'home'],
        'after_call' => ['След разговор', 'home'],
        'missed_call' => ['Пропуснато обаждане', 'home'],
        'site_check' => ['Безплатната проверка на сайта', 'check'],
        'industry_site' => ['Сайт за бранша му', 'industry'],
    ];

    public const DEFAULTS = [
        'bg' => [
            'first_contact' => 'Здравейте, пиша ви от Creatium Lab за {business}. Правим сайтове за малки бизнеси, които улесняват клиентите да се свържат с вас. Ако темата ви е актуална, да ви изпратя кратък пример? {sender}',
            'after_call' => 'Здравейте {name}, благодаря за разговора. Повече за това какво правим за малките бизнеси има на {link}. Ако имате въпрос, пишете ми тук. {sender}, Creatium Lab',
            'missed_call' => 'Здравейте {name}, опитах да ви се обадя от Creatium Lab, но не успяхме да се чуем. Кога ви е удобно да звънна пак? Повече за нас има на {link}. {sender}',
            'site_check' => 'Здравейте {name}, ето безплатната проверка на сайта на {business}. За минута показва какво се вижда зле в Google и какво да се оправи първо. Пуска се на {link}. {sender}, Creatium Lab',
            'industry_site' => 'Здравейте {name}, ето как може да изглежда сайтът на {business} на адрес {link}. Каквото ви допада, можем да го нагодим по вашия бизнес. {sender}, Creatium Lab',
        ],
        'en' => [
            'first_contact' => 'Hello, I am reaching out from Creatium Lab about {business}. We build websites that help customers get in touch with small businesses. Would you like me to send a quick example? {sender}',
            'after_call' => 'Hello {name}, thank you for the call. You can read more about what we do for small businesses at {link}. If you have a question, just reply here. {sender}, Creatium Lab',
            'missed_call' => 'Hello {name}, I tried to call you from Creatium Lab but we missed each other. When is a good time to call again? You can see more about us at {link}. {sender}',
            'site_check' => 'Hello {name}, here is our free website check for {business}. In a minute it shows what looks weak on Google and what to fix first. You can run it at {link}. {sender}, Creatium Lab',
        ],
    ];

    /** Демо сайтът (config creatium.demos) за вида бизнес, както го пазят Harvey и търсенето. */
    private const INDUSTRY_SLUGS = [
        'restaurant' => 'restorant', 'cafe' => 'restorant',
        'hotel' => 'kashta-za-gosti', 'guest_house' => 'kashta-za-gosti',
        'beauty' => 'salon', 'beauty salon' => 'salon', 'hairdresser' => 'salon',
        'fitness' => 'fitnes',
        'dentist' => 'dentalen-centar',
        'lawyer' => 'advokatska-kantora',
        'car_repair' => 'avtoservis', 'car repair' => 'avtoservis',
        'builder' => 'pokrivi', 'roofer' => 'pokrivi', 'roofing' => 'pokrivi', 'roofing contractor' => 'pokrivi',
    ];

    public static function language(?string $lang): string
    {
        return $lang === 'en' ? 'en' : 'bg';
    }

    /** Текстът по подразбиране или null (на английски няма шаблон за сайта на бранша: демо сайтовете са на български). */
    public static function default(string $lang, string $key): ?string
    {
        return self::DEFAULTS[self::language($lang)][$key] ?? null;
    }

    /** Само записаните промени: [език => [ключ => текст]]. */
    public static function saved(): array
    {
        $saved = OutreachSetting::get('message_templates', []);

        return is_array($saved) ? $saved : [];
    }

    /** Шаблоните на един език: записаният текст, иначе този по подразбиране. @return array<string, string> */
    public static function all(string $lang): array
    {
        $lang = self::language($lang);
        $saved = self::saved()[$lang] ?? [];
        $texts = [];
        foreach (array_keys(self::KEYS) as $key) {
            $text = trim((string) ($saved[$key] ?? '')) !== '' ? (string) $saved[$key] : self::default($lang, $key);
            if ($text !== null) {
                $texts[$key] = $text;
            }
        }

        return $texts;
    }

    /** Запазва само това, което се различава от стойността по подразбиране. @param array<string, array<string, string>> $texts */
    public static function save(array $texts): void
    {
        $keep = [];
        foreach (['bg', 'en'] as $lang) {
            foreach ($texts[$lang] ?? [] as $key => $text) {
                $text = trim(preg_replace('/\s+/u', ' ', (string) $text));
                if (isset(self::KEYS[$key]) && $text !== '' && $text !== self::default($lang, $key)) {
                    $keep[$lang][$key] = $text;
                }
            }
        }
        OutreachSetting::put('message_templates', $keep);
    }

    /**
     * Какво не е наред с текст (на български), за формата за редактиране: тирета, двоеточия, „безплатна консултация“,
     * непознат заместител. Връзки и часове (14:30) са позволени.
     *
     * @return list<string>
     */
    public static function violations(string $text): array
    {
        $problems = [];
        if (preg_match('/[\x{2010}-\x{2015}\x{2212}]|(^|\s)-(\s|$)/u', $text)) {
            $problems[] = 'без тирета';
        }
        $plain = preg_replace(['~https?://\S+~i', '/\b\d{1,2}:\d{2}\b/'], '', $text);
        if (str_contains($plain, ':')) {
            $problems[] = 'без двоеточия (освен във връзки и часове)';
        }
        if (preg_match('/безплатн\w*\s+консултаци|free\s+consultation/iu', $text)) {
            $problems[] = 'консултацията не е безплатна';
        }
        preg_match_all('/\{([^}]*)\}/u', $text, $found);
        if (array_diff($found[1], self::PLACEHOLDERS)) {
            $problems[] = 'само {name}, {business}, {link} и {sender}';
        }

        return $problems;
    }

    /** Попълва заместителите. Без име „Здравейте {name},“ става „Здравейте,“. */
    public static function fill(string $text, array $vars): string
    {
        $name = trim((string) ($vars['name'] ?? ''));
        if ($name === '') {
            $text = preg_replace('/,?[ \t]*\{name\}/u', '', $text);
        }
        $text = strtr($text, [
            '{name}' => $name,
            '{business}' => trim((string) ($vars['business'] ?? '')),
            '{link}' => trim((string) ($vars['link'] ?? '')),
            '{sender}' => trim((string) ($vars['sender'] ?? '')),
        ]);

        return trim(preg_replace('/[ \t]{2,}/u', ' ', $text));
    }

    /** Името на демо сайта за вида бизнес, или null. */
    public static function industrySlug(?string $industry): ?string
    {
        $slug = self::INDUSTRY_SLUGS[mb_strtolower(trim((string) $industry))] ?? null;

        return $slug && collect(config('creatium.demos'))->contains('slug', $slug) ? $slug : null;
    }

    /** Първото име на човека, който праща (в общия профил „Админ“ остава „Админ“). */
    public static function senderName(?User $user): string
    {
        return $user ? (preg_split('/\s+/u', trim($user->name))[0] ?? '') : '';
    }

    /** Може ли на този номер да се пише във Viber, WhatsApp или SMS: мобилен номер (стационарните не получават). */
    public static function canMessage(?string $phone, ?string $market = null): bool
    {
        if (! Phone::international($phone, $market)) {
            return false;
        }
        $raw = trim((string) $phone);
        $foreign = (str_starts_with($raw, '+') || str_starts_with($raw, '00')) && ! preg_match('/^(\+|00)359/', preg_replace('/[\s().-]/', '', $raw));

        return OutreachCall::isMobileNumber($phone, $market) || $foreign;
    }

    /**
     * Шаблоните, попълнени за един бизнес, с връзките за трите приложения.
     *
     * @return list<array{key: string, label: string, text: string, viber: string, whatsapp: ?string, sms: ?string}>
     */
    public static function build(string $lang, array $context, ?string $phone, ?string $market, ?User $user): array
    {
        $lang = self::language($lang);
        if (! self::canMessage($phone, $market)) {
            return [];
        }

        $items = [];
        foreach (self::all($lang) as $key => $template) {
            if ($key === 'first_contact' && empty($context['first_contact'])) {
                continue;
            }
            $link = self::link($lang, self::KEYS[$key][1], $context);
            if ($link === null) {
                continue;
            }
            $text = self::fill($template, ['name' => $context['name'] ?? '', 'business' => $context['business'] ?? '', 'link' => $link, 'sender' => self::senderName($user)]);
            $items[] = [
                'key' => $key,
                'label' => self::KEYS[$key][0],
                'text' => $text,
                'viber' => Phone::viberText($text),
                'whatsapp' => Phone::whatsapp($phone, $market, $text),
                'sms' => Phone::sms($phone, $market, $text),
            ];
        }

        return $items;
    }

    /** Обаждане: първият мобилен номер и бизнесът като име. @return array{type: string, id: int, phone: string, templates: list<array>}|array{} */
    public static function forCall(OutreachCall $call, ?User $user): array
    {
        // Който е поискал да не му звъним (или номерът е грешен), не получава и съобщение.
        if (in_array($call->status, ['do_not_contact', 'wrong_number'], true) || $call->do_not_contact_at) {
            return [];
        }
        $phone = collect($call->phones())->first(fn ($p) => $p['href'] && self::canMessage($p['label'], $call->country))['label'] ?? null;
        $lang = self::language($call->language ?: Markets::language($call->country));
        $templates = $phone ? self::build($lang, ['business' => $call->name, 'industry' => $call->industry, 'first_contact' => $call->status === 'new'], $phone, $call->country, $user) : [];

        return $templates ? ['type' => 'call', 'id' => $call->id, 'phone' => $phone, 'templates' => $templates] : [];
    }

    /** Запитване или проект: телефонът на клиента, сайтът му за проверката. @return array{type: string, id: int, phone: string, templates: list<array>}|array{} */
    public static function forProject(Project $project, ?User $user): array
    {
        $lang = self::language($project->locale);
        $business = trim((string) preg_replace('/^(Запитване( за оферта)? от |Проверка на сайт: )/u', '', (string) $project->name));
        $first = preg_split('/\s+/u', $business)[0] ?? '';
        $name = $project->source === 'website' && $first !== '' && ! preg_match('/[.\d@]/u', $first) ? $first : '';
        $templates = self::build($lang, ['business' => $business, 'name' => $name, 'website' => $project->website_url], $project->client_phone, null, $user);

        return $templates ? ['type' => 'project', 'id' => $project->id, 'phone' => (string) $project->client_phone, 'templates' => $templates] : [];
    }

    private static function link(string $lang, string $kind, array $context): ?string
    {
        $en = $lang === 'en';

        return match ($kind) {
            'home' => route($en ? 'en.home' : 'home'),
            'check' => route($en ? 'en.site-check' : 'site-check') . (($domain = \App\Support\Admin\BusinessKeys::domain($context['website'] ?? null)) && ! str_contains($domain, '/') ? '?site=' . rawurlencode($domain) : ''),
            'industry' => $en || ! ($slug = self::industrySlug($context['industry'] ?? null)) ? null : route('demo.show', $slug),
        };
    }
}
