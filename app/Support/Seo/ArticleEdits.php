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
        // SEO фаза 3: разграничени намерения на двете статии за цената и блокове, които следват каталога. Минава след task1.
        'intent' => ['data/seo-phase3/article-edits.json', 'article-edits-intent'],
    ];

    public static function data(string $set = 'task1'): array
    {
        return json_decode(file_get_contents(database_path(self::SETS[$set][0])), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Езикова версия е или списък със замени в тялото, или обект с `body` (същият списък) и полета като `title` и
     * `meta_title`: [старо, ново]. Поле се сменя само ако още е точно старото (празен низ значи празно поле).
     *
     * @return list<array{slug: string, locale: string, status: string, old: ?string, body: ?string, fields: array<string, string>}>
     *                                                                                                                          status: change, applied, edited, no-post, no-locale
     */
    public static function plan(string $set = 'task1'): array
    {
        $out = [];
        foreach (self::data($set) as $slug => $locales) {
            $post = Post::query()->where('slug->bg', $slug)->first();
            foreach ($locales as $locale => $spec) {
                $edits = array_is_list($spec) ? $spec : ($spec['body'] ?? []);
                $fields = array_is_list($spec) ? [] : array_diff_key($spec, ['body' => 1]);
                $row = ['slug' => $slug, 'locale' => $locale, 'status' => 'change', 'old' => null, 'body' => null, 'fields' => []];
                $body = $post?->tr('body', $locale);
                if (! $post) {
                    $row['status'] = 'no-post';
                } elseif ($body === null) {
                    $row['status'] = 'no-locale';
                } else {
                    $row['old'] = $body;
                    $text = str_replace("\r\n", "\n", $body);
                    $done = 0;
                    $edited = false;
                    foreach ($edits as [$old, $new]) {
                        if (trim($new) !== '' && str_contains($text, trim($new))) {
                            $done++;
                        } elseif (substr_count($text, trim($old)) === 1) {
                            $text = str_replace(trim($new) === '' ? $old : trim($old), trim($new) === '' ? '' : trim($new), $text);
                        } elseif (trim($new) === '' && ! str_contains($text, trim($old))) {
                            $done++;
                        } else {
                            $edited = true;
                        }
                    }
                    $changes = [];
                    foreach ($fields as $field => [$old, $new]) {
                        $current = trim((string) (((array) ($post->{$field} ?? []))[$locale] ?? ''));
                        if ($current === trim($old)) {
                            $changes[$field] = $new;
                        } elseif ($current !== trim($new)) {
                            $edited = true;
                        }
                    }
                    if ($edited) {
                        $row['status'] = 'edited';
                    } elseif ($done === count($edits) && $changes === []) {
                        $row['status'] = 'applied';
                    } else {
                        $row['body'] = $edits === [] ? null : $text;
                        $row['fields'] = $changes;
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
                if ($row['body'] !== null) {
                    $body[$row['locale']] = $row['body'];
                }
                foreach ($row['fields'] ?? [] as $field => $value) {
                    $values = (array) ($post->{$field} ?? []);
                    $values[$row['locale']] = $value;
                    $post->{$field} = $values;
                }
            }
            $post->body = $body;
            // Истинска промяна на текста: updated_at (dateModified) се мести.
            $post->save();
        }

        return $ids;
    }
}
