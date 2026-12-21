<?php

namespace App\Support\Admin;

use App\Models\OutreachCall;
use App\Models\User;
use App\Support\Outreach\CommercialScore;
use App\Support\Outreach\MessageTemplates;

/**
 * Лично начало на разговор по бранш (21.12.2026), по шаблони от config/outreach_openers.php, без външен AI.
 * Редът е: кратко представяне, разрешение да продължим, един подходящ въпрос. Заместителите са само потвърдени данни
 * от картата (оценка, отзиви, град, вид); когато данните липсват, цялата част с тях изчезва, а не се измисля.
 * Не започва с критика на сайта и не твърди, че бизнесът губи клиенти.
 */
class ScriptOpeners
{
    public const PLACEHOLDERS = ['sender', 'business', 'city', 'category', 'rating', 'reviews'];

    /**
     * @return array{key: string, label: string, intro: string, context: ?string, permission: string, question: string, service: string, text: string}
     */
    public static function for(OutreachCall $call, ?User $user = null): array
    {
        $key = self::industryKey($call);
        $spec = $key ? config("outreach_openers.industries.$key") : config('outreach_openers.generic');

        $values = [
            'sender' => MessageTemplates::senderName($user),
            'business' => $call->name,
            'city' => $call->city,
            'category' => $call->industryLabel() ?: $call->maps_category,
            // Оценка и отзиви само ако са известни; 0 отзива не е повод да ги споменаваме.
            'rating' => $call->rating !== null && ($call->reviews_count ?? 0) >= 1 ? CommercialScore::number($call->rating) : null,
            'reviews' => ($call->reviews_count ?? 0) >= 1 ? (string) $call->reviews_count : null,
        ];

        $intro = self::render((string) config('outreach_openers.intro'), $values);
        $context = self::render((string) config('outreach_openers.context'), $values) ?: null;
        $permission = self::render((string) config('outreach_openers.permission'), $values);
        $question = self::render((string) $spec['question'], $values);

        return [
            'key' => $key ?? 'generic',
            'label' => $spec['label'],
            'intro' => $intro,
            'context' => $context,
            'permission' => $permission,
            'question' => $question,
            'service' => (string) $spec['service'],
            'text' => trim(implode(' ', array_filter([$intro, $context, $permission]))) . ' ' . $question,
        ];
    }

    /** Бранш по видa на бизнеса и категорията от картата (по думи), или null. */
    public static function industryKey(OutreachCall $call): ?string
    {
        $haystack = mb_strtolower(trim($call->industry . ' ' . $call->maps_category));
        if ($haystack === '') {
            return null;
        }
        foreach ((array) config('outreach_openers.industries') as $key => $spec) {
            foreach ($spec['keywords'] as $word) {
                if (str_contains($haystack, mb_strtolower($word))) {
                    return $key;
                }
            }
        }

        return null;
    }

    /** Замества {име}; част в [[…]] се маха, ако някой заместител в нея няма стойност. */
    public static function render(string $template, array $values): string
    {
        $text = preg_replace_callback('/\[\[(.*?)\]\]/su', function ($m) use ($values) {
            preg_match_all('/\{(\w+)\}/', $m[1], $found);
            foreach ($found[1] as $name) {
                if (blank($values[$name] ?? null)) {
                    return '';
                }
            }

            return $m[1];
        }, $template);

        $text = preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($values[$m[1]] ?? ''), $text);

        return trim(preg_replace('/\s{2,}/u', ' ', $text));
    }

    /**
     * Какво не е наред с шаблон (правилата на собствениците и на този сценарий). Ползва се от теста за всички шаблони.
     *
     * @return list<string>
     */
    public static function violations(string $text): array
    {
        $problems = SalesScripts::violations(preg_replace('/\{(' . implode('|', self::PLACEHOLDERS) . ')\}/', 'x', $text));
        if (preg_match('/губите|губи клиенти|губят клиенти|не ви намират|сайтът ви е|сайта ви е|лош сайт|лошия сайт|остарял|остаряла/iu', $text)) {
            $problems[] = 'без критика на сайта и без твърдение за загубени клиенти';
        }
        if (preg_match('/гарантир|ще ви носи|ще получите|сигурен резултат|първа позиция|първи в google/iu', $text)) {
            $problems[] = 'без обещани резултати';
        }

        return $problems;
    }
}
