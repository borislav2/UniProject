<?php

namespace App\Support;

use App\Models\ContentBlock;

/**
 * Прегледът на собствениците (27.12.2026): сайтът не обещава срок за отговор на запитване. В редакциите от админа сменя само цели низове,
 * които още са точно старите по подразбиране, и маха въпроса „Колко бързо отговаряте?“ със стария му отговор. Преди това копира записа в
 * `<ключ>:backup-2026-12-27` (никога не презаписва копие). Текст, който екипът е редактирал, не се пипа.
 */
class NoReplyTime2026
{
    public const BACKUP = 'backup-2026-12-27';

    public const TEXTS = [
        'Цената е записана в офертата, а отговор получавате до един работен ден. Ние сме с вас по пътя на реализирането.' => 'Цената е записана в офертата и я знаете, преди да започнем. Ние сме с вас по пътя на реализирането.',
        'Отговор в рамките на един работен ден' => 'Говорите директно с нас, без посредници',
        'Разкажете ни за вашите бизнес цели. Ще се свържем с вас в рамките на един работен ден.' => 'Разкажете ни за бизнеса си и какво искате да постигнете.',
        'Оставаме с вас и след пускането. Следим сайта, отговаряме до един работен ден и всеки месец ви пращаме отчет.' => 'Оставаме с вас и след пускането. Следим сайта и всеки месец ви пращаме отчет.',
        'Отговор до 1 работен ден' => 'Говорите директно с нас',
        'Отговаряме до 1 работен ден и разбираме какво ви трябва.' => 'Чуваме се и разбираме какво ви трябва.',
        'Обадете се или ни пишете. Отговаряме до 1 работен ден.' => 'Обадете се или ни пишете.',
        'Получихме, че приемате офертата. Ще се свържем с вас до един работен ден.' => 'Получихме, че приемате офертата. Ще се свържем с вас, за да започнем.',
        'Получихме въпроса ви. Отговаряме до един работен ден.' => 'Получихме въпроса ви и ще ви отговорим.',
        'The price is written in the offer, and you get a reply within one working day. We are with you all the way to results.' => 'The price is written in the offer and you know it before we start. We are with you all the way to launch.',
        'A reply within one working day' => 'You talk to us directly, with no middlemen',
        'Tell us about your business goals. We will get back to you within one working day.' => 'Tell us about your business and what you want to achieve.',
        'We stay with you after launch. We watch the website, reply within one working day and send you a report every month.' => 'We stay with you after launch. We watch the website and send you a report every month.',
        'A reply within 1 working day' => 'You talk to us directly',
        'We reply within 1 working day and learn what you need.' => 'We have a call and learn what you need.',
        'Call or write to us. We reply within 1 working day.' => 'Call or write to us.',
        'We have noted that you accept the offer. We will contact you within one working day.' => 'We have noted that you accept the offer. We will contact you to get started.',
        'We received your question. We answer within one working day.' => 'We received your question and we will answer it.',
    ];

    /** [заглавие, текст] => новата двойка. */
    public const CARDS = [
        [['title' => 'Отговор до един работен ден', 'text' => 'На всяко запитване'], ['title' => 'Директен контакт', 'text' => 'Говорите с хората, които вършат работата']],
        [['title' => 'A reply within one working day', 'text' => 'To every enquiry'], ['title' => 'Direct contact', 'text' => 'You talk to the people who do the work']],
    ];

    public const ANSWERS = [
        'На всяко запитване отговаряме най-късно до един работен ден.',
        'We reply to every enquiry within one working day at the latest.',
    ];

    public static function apply(): int
    {
        $changed = 0;
        foreach (ContentBlock::query()->get() as $block) {
            if (str_contains($block->key, ':backup-') || ! is_array($block->value)) {
                continue;
            }
            $new = self::replace($block->value);
            if ($new === $block->value) {
                continue;
            }
            ContentBlock::firstOrCreate(['key' => $block->key . ':' . self::BACKUP, 'locale' => $block->locale], ['value' => $block->value]);
            $block->update(['value' => $new]);
            $changed++;
        }

        if ($changed) {
            app(Content::class)->flush();
        }

        return $changed;
    }

    public static function replace(array $data): array
    {
        foreach (self::CARDS as [$old, $new]) {
            if (($data['title'] ?? null) === $old['title'] && ($data['text'] ?? null) === $old['text']) {
                return array_merge($data, $new);
            }
        }
        $list = array_is_list($data);
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = self::TEXTS[$value] ?? $value;
            } elseif (is_array($value)) {
                if ($list && in_array($value['a'] ?? null, self::ANSWERS, true)) {
                    unset($data[$key]);

                    continue;
                }
                $data[$key] = self::replace($value);
            }
        }

        return $list ? array_values($data) : $data;
    }
}
