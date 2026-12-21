<?php

namespace App\Support\Seo;

use App\Models\Post;

/**
 * Вътрешни връзки в статии (SEO фаза 1, 21.12.2026). Статиите са в базата на сайта и екипът ги редактира, затова нищо не се пише
 * автоматично: `creatium:weave-article-links` по подразбиране само показва какво ще вмъкне, с `--apply` пази копие
 * (`PostRevisions`) и вмъква, с `--restore` връща. Вмъква един нов абзац преди посочено заглавие; ако заглавието го няма
 * (текстът е сменен) или абзацът вече е там, статията се пропуска. Данните са в `database/data/seo-phase1/article-links.php`.
 */
class ArticleLinks2026
{
    public static function data(): array
    {
        return require database_path('data/seo-phase1/article-links.php');
    }

    /**
     * @return list<array{slug: string, locale: string, status: string, text: string, body: ?string}> status: add, present, no-heading, no-post, no-locale
     */
    public static function plan(): array
    {
        $out = [];
        foreach (self::data() as $slug => $locales) {
            $post = Post::query()->where('slug->bg', $slug)->first();
            foreach ($locales as $locale => $item) {
                $row = ['slug' => $slug, 'locale' => $locale, 'status' => 'add', 'text' => $item['text'], 'body' => null];
                $body = $post?->tr('body', $locale);
                if (! $post) {
                    $row['status'] = 'no-post';
                } elseif ($body === null) {
                    $row['status'] = 'no-locale';
                } elseif (str_contains($body, $item['text']) || self::hasLinks($body, $item['text'])) {
                    $row['status'] = 'present';
                } elseif (! preg_match('/^'.preg_quote($item['before'], '/').'\s*$/mu', $body)) {
                    $row['status'] = 'no-heading';
                } else {
                    $row['body'] = preg_replace('/^('.preg_quote($item['before'], '/').')\s*$/mu', str_replace('\\', '\\\\', $item['text'])."\n\n$1", $body, 1);
                }
                $out[] = $row;
            }
        }

        return $out;
    }

    /** Всички адреси от новия абзац вече са в тялото на статията (тогава нищо не се добавя). */
    private static function hasLinks(string $body, string $text): bool
    {
        preg_match_all('/\]\(([^)]+)\)/u', $text, $m);

        return $m[1] !== [] && collect($m[1])->every(fn ($href) => str_contains($body, "]($href)"));
    }

    /** Записва планираното и връща номерата на копията по статия. */
    public static function apply(array $plan): array
    {
        $ids = [];
        foreach (collect($plan)->where('status', 'add')->groupBy('slug') as $slug => $rows) {
            $post = Post::query()->where('slug->bg', $slug)->first();
            $ids[$slug] = PostRevisions::save($post, 'article-links-2026');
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
