<?php

namespace App\Support\Seo;

use App\Models\Post;

/**
 * Нов текст на статията за цената на сайт (SEO фаза 1, 21.12.2026). Статията е само в базата на сайта (не е в началните
 * данни), затова промяната е ръчна команда `creatium:update-price-article`: по подразбиране само преглед, `--apply` пази
 * копие и записва, `--restore` връща. Не се пипат адрес, автор, дата на публикуване, корица, категория и статус.
 * Съдържанието е в `database/data/seo-phase1/price-article.php`, цените в него са заместители (`PostPlaceholders`).
 */
class PriceArticle2026
{
    public const SLUG = 'kolko-struva-sait';

    /** Показва се като маркер, че новият текст вече е записан. */
    public const MARK = '[[plans_table]]';

    public const LABEL = 'price-article-2026';

    public static function content(): array
    {
        return require database_path('data/seo-phase1/price-article.php');
    }

    public static function post(): ?Post
    {
        return Post::query()->where('slug->bg', self::SLUG)->first();
    }

    public static function applied(Post $post): bool
    {
        return str_contains((string) $post->tr('body', 'bg'), self::MARK);
    }

    /**
     * Какво ще се промени, по езици. Английският се пипа само ако статията вече има английско заглавие.
     *
     * @return array<string, array<string, array{old: ?string, new: string}>>
     */
    public static function plan(Post $post): array
    {
        $out = [];
        foreach (self::content() as $locale => $data) {
            if ($locale === 'en' && ! $post->tr('title', 'en')) {
                continue;
            }
            foreach ($data as $field => $new) {
                $out[$locale][$field] = ['old' => $post->tr($field, $locale), 'new' => $new];
            }
        }

        return $out;
    }

    public static function apply(Post $post): string
    {
        // При повторен запис с --force копие не се прави: първото копие е оригиналът и той остава за --restore.
        $id = self::applied($post) ? (string) (collect(PostRevisions::all($post))->where('label', self::LABEL)->last()['id'] ?? '') : PostRevisions::save($post, self::LABEL);
        foreach (self::plan($post) as $locale => $fields) {
            foreach ($fields as $field => $change) {
                $value = (array) ($post->{$field} ?? []);
                $value[$locale] = $change['new'];
                $post->{$field} = $value;
            }
        }
        // Истинска промяна на съдържанието: updated_at (dateModified) се мести.
        $post->save();

        return $id;
    }
}
