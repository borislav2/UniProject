<?php

namespace App\Support\Seo;

use App\Models\Post;

/**
 * Точни замени в тялото на статии, които живеят в базата (SEO задача 1, 21.12.2026). Всяка замяна е двойка
 * стар и нов текст; старият трябва да се среща точно веднъж, иначе статията на този език се пропуска изцяло
 * (значи екипът я е редактирал и не я пипаме). Преди запис се пази копие (`PostRevisions`), `--restore` го връща.
 * Данните са в `database/data/seo-task1/article-edits.json`. Адрес, заглавие, автор и дати на публикуване не се пипат.
 */
class ArticleEdits
{
    public const LABEL = 'article-edits-task1';

    /** Наборите замени: файл и етикет на копието. `subscription` минава след `task1` и е за деня на пускане на новия модел. */
    public const SETS = [
        'task1' => ['data/seo-task1/article-edits.json', self::LABEL],
        'subscription' => ['data/subscription/article-edits.json', 'article-edits-subscription'],
    ];

    public static function data(string $set = 'task1'): array
    {
        return json_decode(file_get_contents(database_path(self::SETS[$set][0])), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return list<array{slug: string, locale: string, status: string, old: ?string, body: ?string}> status: change, applied, edited, no-post, no-locale */
    public static function plan(string $set = 'task1'): array
    {
        $out = [];
        foreach (self::data($set) as $slug => $locales) {
            $post = Post::query()->where('slug->bg', $slug)->first();
            foreach ($locales as $locale => $edits) {
                $row = ['slug' => $slug, 'locale' => $locale, 'status' => 'change', 'old' => null, 'body' => null];
                $body = $post?->tr('body', $locale);
                if (! $post) {
                    $row['status'] = 'no-post';
                } elseif ($body === null) {
                    $row['status'] = 'no-locale';
                } else {
                    $row['old'] = $body;
                    $text = str_replace("\r\n", "\n", $body);
                    $done = 0;
                    foreach ($edits as [$old, $new]) {
                        if (str_contains($text, trim($new))) {
                            $done++;
                        } elseif (substr_count($text, trim($old)) === 1) {
                            $text = str_replace(trim($old), trim($new), $text);
                        } else {
                            $row['status'] = 'edited';
                            break;
                        }
                    }
                    if ($row['status'] === 'change') {
                        $row['status'] = $done === count($edits) ? 'applied' : 'change';
                        $row['body'] = $row['status'] === 'change' ? $text : null;
                    }
                }
                $out[] = $row;
            }
        }

        return $out;
    }

    /** Записва само редовете със статус `change`; връща номерата на копията по статия. */
    public static function apply(array $plan, string $set = 'task1'): array
    {
        $ids = [];
        foreach (collect($plan)->where('status', 'change')->groupBy('slug') as $slug => $rows) {
            $post = Post::query()->where('slug->bg', $slug)->first();
            $ids[$slug] = PostRevisions::save($post, self::SETS[$set][1]);
            $body = (array) $post->body;
            foreach ($rows as $row) {
                $body[$row['locale']] = $row['body'];
            }
            $post->body = $body;
            // Истинска промяна на текста: updated_at (dateModified) се мести.
            $post->save();
        }

        return $ids;
    }
}
