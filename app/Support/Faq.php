<?php

namespace App\Support;

use App\Support\Seo\PostPlaceholders;

/**
 * Често задаваните въпроси (`questions`) за показване: заместителите за цени ([[plan:N:monthly]] и др., вж. PostPlaceholders)
 * се попълват от `plans` на езика на заявката. Всяко място, което показва въпросите (страници, FAQPage, llms, Kreo), минава оттук.
 * Формата в администрацията чете записания текст направо от Content и затова пази заместителите.
 */
class Faq
{
    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return array_map(function ($item) {
            foreach (['q', 'a'] as $field) {
                if (isset($item[$field])) {
                    $item[$field] = PostPlaceholders::inline($item[$field]);
                }
            }

            return $item;
        }, array_values((array) app(Content::class)->get('questions')));
    }
}
