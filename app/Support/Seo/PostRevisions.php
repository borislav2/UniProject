<?php

namespace App\Support\Seo;

use App\Models\OutreachSetting;
use App\Models\Post;

/**
 * Копие на текстовете на статия преди ръчна промяна с команда (SEO фаза 1, 21.12.2026), за да може да се върне.
 * Пази се в `outreach_settings` под `post_revisions:{slug}` (последните 10). Копира само текстовите полета и
 * оригиналния `updated_at`; адрес, автор, дата на публикуване, корица и категория не се пипат никога.
 */
class PostRevisions
{
    public const FIELDS = ['title', 'excerpt', 'body', 'meta_title', 'meta_description', 'focus_keyword'];

    public const KEEP = 10;

    public static function key(Post $post): string
    {
        return 'post_revisions:'.($post->slug['bg'] ?? $post->id);
    }

    /** @return list<array<string, mixed>> */
    public static function all(Post $post): array
    {
        return array_values((array) OutreachSetting::get(self::key($post), []));
    }

    /** Записва текущото състояние и връща номера на копието. */
    public static function save(Post $post, string $label): string
    {
        $fields = [];
        foreach (self::FIELDS as $field) {
            $fields[$field] = $post->{$field};
        }
        $all = self::all($post);
        $id = now()->format('YmdHis').'-'.(count($all) + 1);
        $all[] = ['id' => $id, 'label' => $label, 'at' => now()->toDateTimeString(), 'updated_at' => $post->updated_at?->toDateTimeString(), 'fields' => $fields];
        OutreachSetting::put(self::key($post), array_slice($all, -self::KEEP));

        return $id;
    }

    /** Връща копие (последното, ако не е посочено; с `$label` само копие на тази команда) и възстановява и `updated_at`. */
    public static function restore(Post $post, ?string $id = null, ?string $label = null): ?array
    {
        $all = self::all($post);
        $found = null;
        foreach (array_reverse($all) as $revision) {
            if (($id === null || $revision['id'] === $id) && ($label === null || ($revision['label'] ?? null) === $label)) {
                $found = $revision;
                break;
            }
        }
        if (! $found) {
            return null;
        }
        foreach ($found['fields'] as $field => $value) {
            $post->{$field} = $value;
        }
        $post->timestamps = false;
        if (! empty($found['updated_at'])) {
            $post->updated_at = $found['updated_at'];
        }
        $post->save();

        return $found;
    }
}
