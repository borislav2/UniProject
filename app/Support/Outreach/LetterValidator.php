<?php

namespace App\Support\Outreach;

use App\Models\OutreachProspect;

/**
 * Проверка на текста на писмо до потенциален клиент (тема и наблюдение, частта между поздрава и подписа), по правилата на собствениците:
 * без тирета и двоеточия, без „безплатна консултация“, без обещания за позиции и резултати, без измислени числа и цени,
 * 60 до 180 думи, без връзки и без думи за отписване (връзката за отписване е в рамката на писмото и не се пипа).
 * Ползва се и за писмата от Claude (LetterWriter), и за шаблонните при пълния автопилот (AutoGuardrails). Връща кодове на нарушения.
 */
class LetterValidator
{
    public const LABELS = [
        'subject_empty' => 'Няма тема.',
        'subject_long' => 'Темата е над 60 знака.',
        'body_empty' => 'Няма текст.',
        'words_short' => 'Текстът е твърде кратък.',
        'words_long' => 'Текстът е твърде дълъг.',
        'dash' => 'Има тире.',
        'colon' => 'Има двоеточие.',
        'free_consultation' => 'Казва „безплатна консултация“.',
        'promise' => 'Обещава позиции или резултати.',
        'price' => 'Споменава цена.',
        'digits' => 'Има число, което не е от доклада или находките.',
        'link' => 'Има връзка или имейл в текста.',
        'unsubscribe_text' => 'Говори за отписване (връзката е в рамката на писмото).',
    ];

    /** Обещания за позиции и резултати на български и английски. Процент и „№1“ са отделно. */
    private const PROMISES = [
        '/гаранти/u', '/ще\s+(ви\s+)?класир/u', '/ще\s+(излезете|се\s+появите|сте)\s+(на\s+)?(първ|топ)/u', '/първа\s+страница/u', '/първо\s+място/u',
        '/номер\s+(едно|1)\b/u', '/ще\s+(увелич|удвои|утрои|нарасн|повиш|подобр)/u', '/пъти\s+повече/u', '/без\s+риск/u', '/сигурен\s+резултат/u',
        '/ще\s+(получите|имате|привлечем|доведем)\s+(повече\s+)?(клиент|запитвания|поръчки|продажби)/u', '/ще\s+ви\s+носи/u', '/топ\s*(3|три|10|десет)\b/u',
        '/guarantee/i', '/\brank(ing)?\s+(first|#?1|number\s+one|at\s+the\s+top)/i', '/\b(first|top)\s+(page|spot|position|place)\b/i', '/number\s+one/i',
        '/\b(double|triple)\s+your\b/i', '/skyrocket/i', '/\bwill\s+(increase|boost|grow|double|triple|improve)\b/i', '/times\s+more\b/i', '/risk[\s-]free/i',
        '/\byou\s+will\s+(get|receive|win)\s+(more\s+)?(customers|clients|enquiries|leads|sales)/i',
    ];

    /**
     * @param array{names?: list<string>, numbers?: list<string>, allow_prices?: bool} $context  names = име и сайт на бизнеса (не се проверяват),
     *                                                                                          numbers = числата, които са позволени
     * @return list<string> кодове от LABELS (празен = минава)
     */
    public static function check(string $subject, string $body, array $context = [], bool $checkLength = true): array
    {
        $problems = [];
        $cfg = (array) config('creatium.outreach.full_autopilot');

        $subject = trim($subject);
        if ($subject === '') {
            $problems[] = 'subject_empty';
        } elseif (mb_strlen($subject) > (int) ($cfg['subject_max'] ?? 60)) {
            $problems[] = 'subject_long';
        }

        $body = trim($body);
        if ($body === '') {
            $problems[] = 'body_empty';
        }

        // Реда на проверките в текста: първо махаме имената на бизнеса, връзките и маркерите на списъка.
        $lines = array_map(fn ($line) => preg_replace('/^\s*[–\-•]\s+/u', '', $line), preg_split('/\R/u', $body) ?: []);
        $named = self::scrubNames(implode("\n", $lines), $context);
        $clean = self::scrubUrls($named);
        $subjectNamed = self::scrubNames($subject, $context);
        $subjectClean = self::scrubUrls($subjectNamed);

        if ($checkLength && $body !== '') {
            $words = preg_match_all('/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', $clean);
            if ($words < (int) ($cfg['words']['min'] ?? 60)) {
                $problems[] = 'words_short';
            } elseif ($words > (int) ($cfg['words']['max'] ?? 180)) {
                $problems[] = 'words_long';
            }
        }

        $all = $subjectClean . "\n" . $clean;
        if (preg_match('/[–—]|(^|\s)-(\s|$)/mu', $all)) {
            $problems[] = 'dash';
        }
        // Двоеточие е позволено само в час (10:30).
        if (preg_match('/:/', preg_replace('/\b\d{1,2}:\d{2}\b/', '', $all))) {
            $problems[] = 'colon';
        }
        if (preg_match('/безплатн\p{L}*\s+консултаци|free\s+consultation/iu', $all)) {
            $problems[] = 'free_consultation';
        }
        if (preg_match('/%|№\s*1/u', $all)) {
            $problems[] = 'promise';
        } else {
            foreach (self::PROMISES as $pattern) {
                if (preg_match($pattern, $all)) {
                    $problems[] = 'promise';
                    break;
                }
            }
        }
        if (empty($context['allow_prices']) && ! config('creatium.outreach.full_autopilot.allow_prices') && preg_match('/[€£$]|\b(eur|euro|gbp|bgn|usd)\b|евро|\bлв\b|лева|лв\./iu', $all)) {
            $problems[] = 'price';
        }
        if (preg_match('/\bhttps?:|www\.|@|\.(bg|com|co\.uk|nl|ie|eu)\b/iu', $named . ' ' . $subjectNamed)) {
            $problems[] = 'link';
        }
        if (preg_match('/отпиш|отпис|unsubscrib|opt[\s-]?out/iu', $all)) {
            $problems[] = 'unsubscribe_text';
        }

        $allowed = self::normalizeAll(array_merge((array) ($cfg['allowed_numbers'] ?? []), (array) ($context['numbers'] ?? [])));
        if (preg_match_all('/\d+(?:[.,]\d+)?/u', preg_replace('/\b\d{1,2}:\d{2}\b/', '', $all), $found)) {
            foreach ($found[0] as $number) {
                if (! in_array(self::normalize($number), $allowed, true)) {
                    $problems[] = 'digits';
                    break;
                }
            }
        }

        return array_values(array_unique($problems));
    }

    /** Махаме името и сайта на бизнеса, за да не броим техните цифри, тирета и двоеточия. */
    private static function scrubNames(string $text, array $context): string
    {
        // Най-дългото име първо: „Brightside“ не бива да разкъсва сайта „brightside.co.uk“, преди да е махнат цял.
        $names = array_filter((array) ($context['names'] ?? []), 'is_string');
        usort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($names as $name) {
            if (mb_strlen($name) >= 2) {
                $text = str_ireplace($name, 'Бизнесът', $text);
            }
        }

        return $text;
    }

    /** Връзките не се броят за тире, двоеточие и цифри (но сами са нарушение, виж проверката за link). */
    private static function scrubUrls(string $text): string
    {
        return preg_replace('#https?://\S+#iu', '', $text);
    }

    /** Числата, които са истински за този бизнес: оценката и броят проблеми от доклада, числата в находките. */
    public static function numbersFor(OutreachProspect $prospect): array
    {
        $numbers = [];
        $report = is_array($prospect->site_report) ? $prospect->site_report : [];
        if (isset($report['score'])) {
            $numbers[] = (string) (int) $report['score'];
        }
        if (isset($report['home_score'])) {
            $numbers[] = (string) (int) $report['home_score'];
        }
        $issues = (array) ($report['issues'] ?? []);
        if ($issues !== []) {
            $numbers[] = (string) count($issues);
            foreach (array_count_values(array_column($issues, 'severity')) as $count) {
                $numbers[] = (string) $count;
            }
        }
        foreach ((array) ($report['issues'] ?? []) as $issue) {
            $numbers = array_merge($numbers, self::digitsIn(($issue['title'] ?? '') . ' ' . ($issue['detail'] ?? '')));
        }
        $findings = (array) $prospect->findings;
        if ($findings !== []) {
            $numbers[] = (string) count($findings);
        }
        foreach ($findings as $finding) {
            $numbers = array_merge($numbers, self::digitsIn(($finding['title'] ?? '') . ' ' . ($finding['detail'] ?? '')));
        }

        return array_values(array_unique($numbers));
    }

    /** Имената, които не се проверяват: фирмата, сайтът и домейнът. */
    public static function namesFor(OutreachProspect $prospect): array
    {
        $host = $prospect->website ? preg_replace('/^www\./', '', (string) parse_url((string) $prospect->website, PHP_URL_HOST)) : null;

        return array_values(array_filter([$prospect->company, $host, $prospect->first_name]));
    }

    public static function context(OutreachProspect $prospect): array
    {
        return ['names' => self::namesFor($prospect), 'numbers' => self::numbersFor($prospect)];
    }

    /** @return list<string> */
    private static function digitsIn(string $text): array
    {
        return preg_match_all('/\d+(?:[.,]\d+)?/u', $text, $m) ? $m[0] : [];
    }

    private static function normalize(string $number): string
    {
        return str_replace(',', '.', trim($number));
    }

    private static function normalizeAll(array $numbers): array
    {
        return array_map(fn ($n) => self::normalize((string) $n), $numbers);
    }

    /** Кодовете като български текст за екрана. */
    public static function describe(array $codes): string
    {
        return implode(' ', array_map(fn ($code) => self::LABELS[$code] ?? $code, $codes));
    }
}
