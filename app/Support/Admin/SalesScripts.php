<?php

namespace App\Support\Admin;

use App\Models\OutreachSetting;
use App\Models\User;
use App\Support\Outreach\MessageTemplates;

/**
 * Сценарии и възражения (ADMIN-PLAN 2.4). Две редактируеми части в outreach_settings (ключ sales_scripts):
 *  - „Какво казваме“: начало на разговора, въпроси (по един на ред) и край с връзката към безплатната проверка на сайта;
 *  - „Ако кажат…“: възражение (етикет) и предложен отговор. Етикетите са и причините за загуба в етапите (admin/projects/_pipeline).
 * Записва се цялата редактирана стойност; празно поле връща текста по подразбиране. Заместители: {link} (проверката на сайта) и {sender}
 * (първото име на човека). Текстовете следват правилото на собствениците: без тирета и двоеточия (освен във връзки и часове),
 * консултацията не е „безплатна“, никакви обещани резултати или позиции. „Друго“ е винаги последната причина за загуба.
 */
class SalesScripts
{
    public const OTHER = 'Друго';

    public const SAY = [
        'opening' => 'Начало на разговора',
        'discovery' => 'Въпроси (по един на ред)',
        'closing' => 'Край на разговора',
    ];

    public const DEFAULT_SAY = [
        'opening' => 'Здравейте, казвам се {sender} и се обаждам от Creatium Lab. Правим сайтове и онлайн реклама за малки бизнеси. Удобно ли ви е да говорим две минути, или да ви звънна по-късно?',
        'discovery' => "Как клиентите ви намират днес?\nИмате ли сайт и кой го поддържа?\nОткъде идват повечето запитвания сега?\nКакво би ви се искало да работи по-добре онлайн?\nКой решава за сайта и рекламата при вас?",
        'closing' => 'Мога да ви пратя безплатната проверка на сайта ви на {link}. За минута показва какво се вижда зле в Google и какво да се оправи първо. Ако искате да обсъдим повече, можем да запазим час за консултация. Кога ви е удобно?',
    ];

    /** @var list<array{label: string, answer: string}> */
    public const DEFAULT_OBJECTIONS = [
        ['label' => 'Цена', 'answer' => 'Разбирам. Работим с месечен абонамент без капаро, а цената зависи от това какво ви трябва, затова не искам да ви казвам число на сляпо. Мога да ви кажа от колко започват пакетите и да видим кой има смисъл за вас. Или започнете с безплатната проверка на сайта, за да видите какво изобщо има за оправяне.'],
        ['label' => 'Имам познат, който ще ми го направи', 'answer' => 'Добре е да имате човек, на когото вярвате. Попитайте го три неща. Кой ще поддържа сайта след година, кой ще следи дали работи и дали е направен така, че да ви носи запитвания, а не само да изглежда добре. Ако отговорите са ясни, нямате нужда от нас. Ако не са, безплатната проверка ще покаже какво има да се оправи.'],
        ['label' => 'Нямам време', 'answer' => 'Разбирам, затова ще бъда кратък. Предлагам да ви изпратя безплатната проверка на сайта, която можете да прегледате когато ви е удобно, и да ви звънна пак в ден и час по ваш избор за пет минути.'],
        ['label' => 'Facebook ми стига', 'answer' => 'Facebook върши добра работа за хората, които вече ви познават. Сайтът е нещо различно. Той е ваш, не зависи от правилата на една платформа и е мястото, където ви намират хората, които търсят услугата ви в Google. Не казвам да спирате Facebook, а да видите дали не пропускате търсения. Безплатната проверка показва как се вижда сайтът ви в Google.'],
        ['label' => 'Вече имам сайт', 'answer' => 'Чудесно, тогава е най-полезно да видим дали сайтът ви върши работа. Безплатната проверка за минута показва какво се вижда зле в Google и какво да се оправи първо. Ако всичко е наред, ще ви го кажа честно.'],
        ['label' => 'Ще помисля', 'answer' => 'Разбира се. За да мислите по нещо конкретно, мога да ви пратя проверката на сайта ви и кратко описание какво предлагаме. Кога да ви се обадя пак, например след два дни?'],
    ];

    private static ?array $memo = null;

    /** @return array{say: array<string, string>, objections: list<array{label: string, answer: string}>} */
    public static function all(): array
    {
        if (self::$memo !== null) {
            return self::$memo;
        }
        $saved = OutreachSetting::get('sales_scripts', []);
        $saved = is_array($saved) ? $saved : [];

        $say = [];
        foreach (self::DEFAULT_SAY as $key => $default) {
            $text = trim((string) ($saved['say'][$key] ?? ''));
            $say[$key] = $text !== '' ? $text : $default;
        }
        $objections = collect($saved['objections'] ?? [])
            ->map(fn ($o) => ['label' => trim((string) ($o['label'] ?? '')), 'answer' => trim((string) ($o['answer'] ?? ''))])
            ->filter(fn ($o) => $o['label'] !== '' && $o['answer'] !== '')
            ->values()->all();

        return self::$memo = ['say' => $say, 'objections' => $objections ?: self::DEFAULT_OBJECTIONS];
    }

    public static function forget(): void
    {
        self::$memo = null;
    }

    /** @param array{say?: array, objections?: array} $input */
    public static function save(array $input): void
    {
        $say = [];
        foreach (array_keys(self::DEFAULT_SAY) as $key) {
            $say[$key] = trim(preg_replace('/[ \t]+/u', ' ', (string) ($input['say'][$key] ?? '')));
        }
        $objections = [];
        foreach ($input['objections'] ?? [] as $row) {
            $label = trim(preg_replace('/\s+/u', ' ', (string) ($row['label'] ?? '')));
            $answer = trim((string) ($row['answer'] ?? ''));
            if ($label !== '' && $answer !== '' && mb_strtolower($label) !== mb_strtolower(self::OTHER)) {
                $objections[] = ['label' => $label, 'answer' => $answer];
            }
        }
        OutreachSetting::put('sales_scripts', ['say' => $say, 'objections' => $objections]);
        self::forget();
    }

    /** Етикетите на възраженията + „Друго“: причините за загуба. @return list<string> */
    public static function lostReasons(): array
    {
        return array_merge(array_column(self::all()['objections'], 'label'), [self::OTHER]);
    }

    /** Текстовете с попълнени заместители за човека, който гледа: {link} = безплатната проверка на сайта, {sender} = първото му име. */
    public static function filled(?User $user): array
    {
        $all = self::all();
        $fill = fn (string $text) => trim(strtr($text, ['{link}' => route('site-check'), '{sender}' => MessageTemplates::senderName($user)]));

        return [
            'opening' => $fill($all['say']['opening']),
            'discovery' => array_values(array_filter(array_map('trim', preg_split('/\R/u', $all['say']['discovery'])))),
            'closing' => $fill($all['say']['closing']),
            'objections' => array_map(fn ($o) => ['label' => $o['label'], 'answer' => $fill($o['answer'])], $all['objections']),
        ];
    }

    /** Какво не е наред с текст: тирета, двоеточия, „безплатна консултация“, непознат заместител. @return list<string> */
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
        if (array_diff($found[1], ['link', 'sender'])) {
            $problems[] = 'само {link} и {sender}';
        }

        return $problems;
    }

    /** Етикет в списъка с причини за загуба на запитване: записаният текст, ако е от списъка; иначе „Друго“ (стар свободен текст). */
    public static function bucket(?string $reason): string
    {
        $reason = trim((string) $reason);
        if ($reason === '') {
            return 'Без причина';
        }

        return in_array($reason, self::lostReasons(), true) ? $reason : self::OTHER;
    }
}
