<?php

namespace App\Support\Seo;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Internal links that weave themselves: nothing here edits a post body.
 *  - related(): „Свързани статии“ under a post (same category, shared focus keyword words, then the neighbours in time);
 *  - readMore(): the latest posts of a blog category for service, industry, packages and site check pages;
 *  - hub() / startHere(): the topic hub that a blog category page shows (config `blog_hubs`, keyed by the Bulgarian category slug).
 * Only ids are cached (one hour), under a version key that a saved or deleted Post bumps, so a new article shows up at once.
 */
class InternalLinks
{
    public const RELATED = 4;

    public const READ_MORE = 3;

    private const TTL = 3600;

    public static function flush(): void
    {
        try {
            Cache::forever('internal-links:v', Str::random(10));
        } catch (\Throwable) {
            // A cache that is down never blocks saving a post.
        }
    }

    /** Visible posts in the page language that fit this post, most fitting first. Never the post itself. */
    public static function related(Post $post, ?string $locale = null, int $limit = self::RELATED): Collection
    {
        $locale ??= app()->getLocale();
        $ids = self::cached("related:{$post->id}:$locale:$limit", function () use ($post, $locale, $limit) {
            $mine = self::stems($post->tr('focus_keyword', $locale));
            $since = $post->published_at?->getTimestamp() ?? 0;

            return Post::visible($locale)->whereKeyNot($post->id)
                ->get(['id', 'post_category_id', 'focus_keyword', 'published_at'])
                ->map(function (Post $other) use ($post, $mine, $locale, $since) {
                    $shared = count(array_intersect($mine, self::stems($other->tr('focus_keyword', $locale))));
                    $score = ($post->post_category_id && $other->post_category_id === $post->post_category_id ? 100 : 0) + min($shared, 3) * 20;

                    $time = $other->published_at?->getTimestamp() ?? 0;

                    // Equal score: the posts published just before this one, then the newest, so every article gets links and not only the latest four.
                    return [$other->id, $score, $time <= $since ? 1 : 0, $time];
                })
                ->sortByDesc(fn ($row) => [$row[1], $row[2], $row[3]])
                ->take($limit)
                ->pluck(0)
                ->all();
        });

        return self::load($ids);
    }

    /** The latest posts of a blog category (Bulgarian slug) plus the address of its hub, or null when there is nothing to show. */
    public static function readMore(?string $bgSlug, ?string $locale = null, int $limit = self::READ_MORE): ?array
    {
        $locale ??= app()->getLocale();
        $category = $bgSlug ? PostCategory::findBySlug($bgSlug, 'bg') : null;
        if (! $category || ! $category->tr('slug', $locale)) {
            return null;
        }

        $ids = self::cached("category:{$category->id}:$locale:$limit", fn () => Post::visible($locale)
            ->where('post_category_id', $category->id)->latest('published_at')->take($limit)->pluck('id')->all());
        $posts = self::load($ids);
        if ($posts->isEmpty()) {
            return null;
        }

        return [
            'posts' => $posts,
            'name' => $category->trOrBg('name'),
            'url' => lroute('blog.category', ['slug' => $category->tr('slug', $locale)], $locale),
        ];
    }

    /** The hub text of a category in the page language (config `blog_hubs`, keyed by the Bulgarian slug), or null for a category without one. */
    public static function hub(PostCategory $category): ?array
    {
        $hub = ((array) site('blog_hubs'))[$category->tr('slug', 'bg')] ?? null;

        return is_array($hub) ? $hub : null;
    }

    /** Hand picked posts (BG slugs of the hub, shown in the page language), topped up with the oldest posts of the category. */
    public static function startHere(PostCategory $category, array $bgSlugs, ?string $locale = null, int $limit = 3): Collection
    {
        $locale ??= app()->getLocale();
        $ids = self::cached("start:{$category->id}:$locale:" . md5(implode(',', $bgSlugs)), function () use ($category, $bgSlugs, $locale, $limit) {
            $picked = [];
            foreach ($bgSlugs as $slug) {
                $post = Post::visible($locale)->where('slug->bg', $slug)->where('post_category_id', $category->id)->first(['id']);
                if ($post && ! in_array($post->id, $picked, true)) {
                    $picked[] = $post->id;
                }
            }
            $picked = array_slice($picked, 0, $limit);
            if (count($picked) < $limit) {
                $more = Post::visible($locale)->where('post_category_id', $category->id)->whereNotIn('id', $picked)
                    ->orderBy('published_at')->take($limit - count($picked))->pluck('id')->all();
                $picked = array_merge($picked, $more);
            }

            return $picked;
        });

        return self::load($ids);
    }

    private static function cached(string $key, \Closure $callback): array
    {
        try {
            $version = Cache::get('internal-links:v', '0');

            return Cache::remember("internal-links:$version:$key", self::TTL, $callback);
        } catch (\Throwable) {
            return $callback();
        }
    }

    /** Models for cached ids, in that order, only those that are still visible. */
    private static function load(array $ids): Collection
    {
        if ($ids === []) {
            return collect();
        }
        $posts = Post::with('category')->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $posts[$id] ?? null)->filter(fn (?Post $p) => $p && $p->isVisible())->values();
    }

    /** Word stems (first five letters of words with four letters or more), so „сайтове“ and „сайт“ meet. */
    private static function stems(?string $keyword): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $keyword), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_map(fn ($w) => mb_substr($w, 0, 5), array_filter($words, fn ($w) => mb_strlen($w) >= 4))));
    }
}
