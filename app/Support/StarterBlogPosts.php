<?php

namespace App\Support;

use App\Models\Post;
use App\Models\PostCategory;
use Illuminate\Support\Carbon;

/**
 * Първите статии на блога (database/data/blog-posts.php). Добавят се веднъж от миграция:
 * първите три излизат веднага, а всяка следваща е насрочена 2–4 дни след предишната, в 9:00 българско време.
 * Насрочените статии се показват сами, когато дойде датата им (Post::visible()).
 */
class StarterBlogPosts
{
    public const PUBLISH_NOW = 3;

    /** Дни между две насрочени статии: редуват се, за да не излизат в един и същ ден от седмицата. */
    public const GAPS = [3, 2, 4, 3, 4, 2];

    public static function data(string $file = 'blog-posts.php'): array
    {
        $data = require database_path('data/' . $file);

        // The English version of a post sits in database/data/en/{Bulgarian slug}.md (see english()). It is merged here as
        // title_en, slug_en, excerpt_en and body_en, unless the data file already carries those keys itself.
        foreach ($data['posts'] as $i => $post) {
            $english = self::english($post['slug']);
            if ($english) {
                $data['posts'][$i] += ['title_en' => $english['title'], 'slug_en' => $english['slug'], 'excerpt_en' => $english['excerpt'], 'body_en' => $english['body']];
            }
        }

        return $data;
    }

    public const ENGLISH_DIR = 'data/en';

    /**
     * The English text of a post, from database/data/en/{Bulgarian slug}.md: the first three lines are the title, the slug and the
     * excerpt, then a line with three dashes, then the Markdown body. Null when the file does not exist.
     *
     * @return array{title: string, slug: string, excerpt: string, body: string}|null
     */
    public static function english(string $bulgarianSlug): ?array
    {
        $path = database_path(self::ENGLISH_DIR . "/$bulgarianSlug.md");
        if (! is_file($path)) {
            return null;
        }

        [$head, $body] = array_pad(explode("\n---\n", str_replace("\r\n", "\n", file_get_contents($path)), 2), 2, '');
        $lines = array_map('trim', explode("\n", trim($head)));

        return ['title' => $lines[0] ?? '', 'slug' => $lines[1] ?? '', 'excerpt' => $lines[2] ?? '', 'body' => trim($body)];
    }

    /** True when no other post already uses this English address. */
    public static function englishSlugIsFree(string $slug, ?int $exceptId = null): bool
    {
        return ! Post::where('slug->en', $slug)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }

    /** The English address, or the same with -2, -3 ... added when another post already has it. */
    private static function uniqueEnglishSlug(string $slug, ?int $exceptId = null): string
    {
        $candidate = $slug;
        for ($n = 2; ! self::englishSlugIsFree($candidate, $exceptId); $n++) {
            $candidate = "$slug-$n";
        }

        return $candidate;
    }

    /**
     * Gives the posts of $file their English version (title_en, slug_en, excerpt_en, body_en) where the post exists and its English
     * title is still empty. A post with an English title (written by the owners or filled earlier) is never touched, and the
     * Bulgarian fields are never changed. Returns the number of posts filled.
     */
    public static function fillEnglish(string $file): int
    {
        $filled = 0;
        foreach (self::data($file)['posts'] as $data) {
            if (blank($data['title_en'] ?? null) || blank($data['body_en'] ?? null)) {
                continue;
            }
            $post = Post::where('slug->bg', $data['slug'])->first();
            if (! $post || filled($post->tr('title', 'en'))) {
                continue;
            }

            $fields = [
                'title' => $data['title_en'],
                'slug' => filled($post->tr('slug', 'en')) && self::englishSlugIsFree($post->tr('slug', 'en'), $post->id)
                    ? $post->tr('slug', 'en') : self::uniqueEnglishSlug($data['slug_en'], $post->id),
                'excerpt' => filled($post->tr('excerpt', 'en')) ? $post->tr('excerpt', 'en') : $data['excerpt_en'],
                'body' => filled($post->tr('body', 'en')) ? $post->tr('body', 'en') : trim($data['body_en']),
            ];
            foreach ($fields as $field => $value) {
                $values = (array) $post->getAttribute($field);
                $post->setAttribute($field, array_merge($values, ['en' => $value]));
            }
            self::saveKeepingDates($post);
            $filled++;
        }

        return $filled;
    }

    /**
     * Saves a post without touching updated_at. A back-fill (English text, cover, longer starter text) is not a change the owners
     * made to the article, and updated_at is what the JSON-LD dateModified, the sitemap lastmod and the visible „Обновено“ line show.
     */
    private static function saveKeepingDates(Post $post): void
    {
        $post->timestamps = false;
        $post->save();
    }

    /** The moments (UTC) at which back-fills bumped updated_at on many posts at once, and how far around each one counts as the same run. */
    public const BULK_WINDOWS = ['2026-11-24 20:03', '2026-11-25 07:53', '2026-11-25 11:09'];

    public const BULK_WINDOW_MINUTES = 10;

    /**
     * Puts updated_at back to the publish date (the creation date for a post without one) on posts from the data files whose
     * updated_at falls inside one of the bulk windows and is later than that date: those timestamps come from a back-fill, not from an
     * edit, and they made dateModified, the sitemap lastmod and „Обновено“ wrong. A post edited at any other time is not touched.
     * Returns the number of posts fixed.
     *
     * @param  list<string>|null  $windows  UTC moments, default BULK_WINDOWS
     */
    public static function restoreBulkTimestamps(?array $windows = null): int
    {
        $windows = array_map(fn ($w) => Carbon::parse($w, 'UTC'), $windows ?? self::BULK_WINDOWS);
        $slugs = [];
        foreach (glob(database_path('data/*.php')) as $path) {
            foreach (self::data(basename($path))['posts'] as $post) {
                $slugs[] = $post['slug'];
            }
        }

        $fixed = 0;
        foreach (Post::whereIn('slug->bg', $slugs)->get() as $post) {
            $base = $post->published_at ?? $post->created_at;
            $updated = $post->updated_at;
            if (! $base || ! $updated || ! $updated->gt($base)) {
                continue;
            }
            $inWindow = collect($windows)->contains(fn (Carbon $w) => abs($updated->diffInSeconds($w, false)) <= self::BULK_WINDOW_MINUTES * 60);
            if (! $inWindow) {
                continue;
            }
            $post->updated_at = $base;
            $post->timestamps = false;
            $post->save();
            $fixed++;
        }

        return $fixed;
    }

    /** Articles whose text was changed on purpose after they were first imported: the new text is in the data files, the old one in blog-previous. */
    public const REFRESHED = ['kolko-struva-sait-za-malak-biznes-2026'];

    /** The text the article had before it was refreshed: {slug}.md (Bulgarian) or {slug}.en.md (English), or null. */
    public static function refreshedPrevious(string $slug, string $locale): ?string
    {
        $file = database_path(self::PREVIOUS_DIR . "/$slug" . ($locale === 'en' ? '.en' : '') . '.md');

        return is_file($file) ? trim(file_get_contents($file)) : null;
    }

    /**
     * Gives the REFRESHED articles their new text, per language and only where the text in the database is still exactly the previous
     * text kept in database/data/blog-previous. Anything the owners edited stays. This is a real content change, so updated_at moves.
     *
     * @return array{bg: int, en: int}
     */
    public static function refreshBodies(): array
    {
        $done = ['bg' => 0, 'en' => 0];
        foreach (self::REFRESHED as $slug) {
            $post = Post::where('slug->bg', $slug)->first();
            if (! $post) {
                continue;
            }
            $new = [];
            foreach (glob(database_path('data/*.php')) as $path) {
                foreach (self::data(basename($path))['posts'] as $data) {
                    if ($data['slug'] === $slug) {
                        $new = ['bg' => trim($data['body']), 'en' => trim((string) ($data['body_en'] ?? ''))];
                    }
                }
            }
            $body = (array) $post->body;
            foreach (['bg', 'en'] as $locale) {
                $previous = self::refreshedPrevious($slug, $locale);
                $current = trim((string) ($body[$locale] ?? ''));
                if (filled($new[$locale] ?? null) && $previous !== null && $current === $previous && $current !== $new[$locale]) {
                    $body[$locale] = $new[$locale];
                    $done[$locale]++;
                }
            }
            if ($body !== (array) $post->body) {
                $post->body = $body;
                $post->save();
            }
        }

        return $done;
    }

    /** The news articles of the week 07.12 to 13.12.2026 that were fact checked against their sources (06.12.2026) and corrected. */
    public const CORRECTED_NEWS = [
        'vrazki-za-rezervatsiya-v-google-profila-kontrol',
        'klikove-ot-ai-otgovorite-v-google-search-console',
        'vidimost-v-ai-tarseneto-na-google-pet-saveta',
        'performance-max-snimki-ot-sayta-po-podrazbirane',
        'meta-reklami-avtomatichni-promokodove-na-sayta',
        'falshivi-reklami-v-google-saveti-za-biznesa',
        'kiber-ponedelnik-2026-ai-trafik-kam-magazinite',
        'google-osnovno-obnovlenie-dekemvri-2026',
    ];

    /**
     * Gives the CORRECTED_NEWS posts their corrected text, per language and per field (body, and title and excerpt where
     * database/data/blog-previous/{slug}.meta.json holds the earlier ones), and only where the stored value is still exactly the
     * earlier text, so an edit by the owners is never overwritten. The posts are not published yet and the change is a
     * bookkeeping fix, so updated_at stays (timestamps rule).
     *
     * @return array{bg: int, en: int}
     */
    public static function correctNews(): array
    {
        $done = ['bg' => 0, 'en' => 0];
        foreach (self::CORRECTED_NEWS as $slug) {
            $post = Post::where('slug->bg', $slug)->first();
            if (! $post) {
                continue;
            }
            $new = [];
            foreach (glob(database_path('data/daily-*.php')) as $path) {
                foreach (self::data(basename($path))['posts'] as $data) {
                    if ($data['slug'] === $slug) {
                        $new = [
                            'body' => ['bg' => trim($data['body']), 'en' => trim((string) ($data['body_en'] ?? ''))],
                            'title' => ['bg' => trim($data['title']), 'en' => trim((string) ($data['title_en'] ?? ''))],
                            'excerpt' => ['bg' => trim($data['excerpt']), 'en' => trim((string) ($data['excerpt_en'] ?? ''))],
                        ];
                    }
                }
            }
            $meta = [];
            $metaFile = database_path(self::PREVIOUS_DIR . "/$slug.meta.json");
            if (is_file($metaFile)) {
                $meta = json_decode(file_get_contents($metaFile), true) ?: [];
            }

            foreach (['body', 'title', 'excerpt'] as $field) {
                $values = (array) $post->{$field};
                foreach (['bg', 'en'] as $locale) {
                    $previous = $field === 'body' ? self::refreshedPrevious($slug, $locale) : (isset($meta[$field][$locale]) ? trim($meta[$field][$locale]) : null);
                    $current = trim((string) ($values[$locale] ?? ''));
                    $replacement = $new[$field][$locale] ?? '';
                    if ($replacement !== '' && $previous !== null && $current === $previous && $current !== $replacement) {
                        $values[$locale] = $replacement;
                        $done[$locale]++;
                    }
                }
                if ($values !== (array) $post->{$field}) {
                    $post->{$field} = $values;
                }
            }
            if ($post->isDirty()) {
                $post->timestamps = false;
                $post->save();
            }
        }

        return $done;
    }

    /** Датите на публикуване по реда на статиите. */
    public static function schedule(int $count, Carbon $start): array
    {
        $dates = [];
        $next = $start->copy()->timezone('Europe/Sofia')->setTime(9, 0);

        for ($i = 0; $i < $count; $i++) {
            if ($i < self::PUBLISH_NOW) {
                // Минути разлика, за да е стабилен редът в блога.
                $dates[] = $start->copy()->subMinutes(self::PUBLISH_NOW - $i)->utc();
                continue;
            }
            $next = $next->copy()->addDays(self::GAPS[($i - self::PUBLISH_NOW) % count(self::GAPS)]);
            $dates[] = $next->copy()->utc();
        }

        return $dates;
    }

    public const EXPANDED_DIR = 'data/blog-expanded';

    public const PREVIOUS_DIR = 'data/blog-previous';

    /** The earlier expanded text of a post that was expanded again (search console pass, 25.11.2026), or null. */
    public static function previousBody(string $slug): ?string
    {
        $file = database_path(self::PREVIOUS_DIR . "/$slug.md");

        return is_file($file) ? trim(file_get_contents($file)) : null;
    }

    public const COVERS_DIR = 'images/blog';

    /**
     * По-дългите версии на първите статии (database/data/blog-expanded/{slug}.md) и кориците им (public/images/blog/{slug}.webp).
     * Текстът се сменя само ако статията е непроменена от админа (още е точно оригиналът от blog-posts.php / summit-posts.php),
     * а корицата се слага само ако статията няма снимка. Каквото собствениците са редактирали, не се пипа.
     *
     * @return array{bodies: int, covers: int}
     */
    public static function expand(): array
    {
        $originals = [];
        foreach (['blog-posts.php', 'summit-posts.php'] as $file) {
            foreach (self::data($file)['posts'] as $post) {
                $originals[$post['slug']] = trim($post['body']);
            }
        }

        $done = ['bodies' => 0, 'covers' => 0];
        foreach (glob(database_path(self::EXPANDED_DIR . '/*.md')) as $path) {
            $slug = basename($path, '.md');
            $post = Post::where('slug->bg', $slug)->first();
            if (! $post) {
                continue;
            }

            $body = $post->body;
            // Replaced when the text is still the original or, for a post that got a newer expanded version, exactly the previous
            // expanded version (kept in database/data/blog-previous/{slug}.md). Anything the owners edited stays.
            $previous = self::previousBody($slug);
            $current = trim((string) ($body['bg'] ?? ''));
            if ($current !== trim(file_get_contents($path)) && ((isset($originals[$slug]) && $current === $originals[$slug]) || ($previous !== null && $current === $previous))) {
                $post->body = ['bg' => trim(file_get_contents($path))] + (array) $body;
                $done['bodies']++;
            }

            $cover = self::COVERS_DIR . "/$slug.webp";
            if (blank($post->cover_image) && is_file(public_path($cover))) {
                $post->cover_image = $cover;
                $done['covers']++;
            }

            self::saveKeepingDates($post);
        }

        return $done;
    }

    /**
     * Насрочва черновите от $file за $at: стават публикувани с тази дата и се показват сами, когато тя дойде.
     * Пипа само статии, които още са чернови без дата (ако собствениците вече са ги публикували или насрочили, остават така).
     * Първата статия от файла получава най-късната минута, за да е най-отгоре в блога.
     */
    public static function publishDraftsAt(Carbon $at, string $file): int
    {
        $posts = self::data($file)['posts'];
        $count = 0;
        foreach ($posts as $i => $data) {
            // toBase(): publishing a draft on a date is not an edit of the text, updated_at stays.
            $count += Post::where('slug->bg', $data['slug'])->where('status', 'draft')->whereNull('published_at')->toBase()
                ->update(['status' => 'published', 'published_at' => $at->copy()->addMinutes(count($posts) - 1 - $i)->utc()]);
        }

        return $count;
    }

    /**
     * Слага корици на статии, които вече са в базата (import() пропуска съществуващите): за всяка статия от $file с 'cover',
     * чийто файл съществува, и само ако cover_image още е празен (по български адрес). Каквото е качено или сменено, не се пипа.
     * Връща броя на пълнените.
     */
    public static function fillCovers(string $file): int
    {
        $filled = 0;
        foreach (self::data($file)['posts'] as $data) {
            if (empty($data['cover']) || ! is_file(public_path($data['cover']))) {
                continue;
            }
            $post = Post::where('slug->bg', $data['slug'])->first();
            if ($post && blank($post->cover_image)) {
                $post->cover_image = $data['cover'];
                self::saveKeepingDates($post);
                $filled++;
            }
        }

        return $filled;
    }

    /**
     * Добавя статиите, които още ги няма (по адрес на български). Връща броя на добавените.
     * С $status = 'draft' влизат като чернови без дата: собствениците ги преглеждат и публикуват от админа.
     */
    public static function import(?Carbon $start = null, string $file = 'blog-posts.php', string $status = 'published'): int
    {
        $data = self::data($file);
        $categories = [];
        foreach ($data['categories'] as $key => $names) {
            $categories[$key] = PostCategory::findBySlug($names['bg'][1], 'bg') ?? PostCategory::create([
                'name' => ['bg' => $names['bg'][0], 'en' => $names['en'][0]],
                'slug' => ['bg' => $names['bg'][1], 'en' => $names['en'][1]],
            ]);
        }

        $dates = self::schedule(count($data['posts']), $start ?? now());
        $added = 0;
        foreach ($data['posts'] as $i => $post) {
            if (Post::where('slug->bg', $post['slug'])->exists()) {
                continue;
            }
            $english = filled($post['title_en'] ?? null) && filled($post['body_en'] ?? null);
            Post::create([
                'post_category_id' => $categories[$post['category']]->id,
                'title' => ['bg' => $post['title']] + ($english ? ['en' => $post['title_en']] : []),
                'slug' => ['bg' => $post['slug']] + ($english ? ['en' => self::uniqueEnglishSlug($post['slug_en'])] : []),
                'excerpt' => ['bg' => $post['excerpt']] + ($english ? ['en' => $post['excerpt_en']] : []),
                'body' => ['bg' => trim($post['body'])] + ($english ? ['en' => trim($post['body_en'])] : []),
                // Корица по избор ('cover' = път под public/): само ако файлът съществува.
                'cover_image' => isset($post['cover']) && is_file(public_path($post['cover'])) ? $post['cover'] : null,
                'status' => $status,
                // A post can carry its own 'publish_at' (Sofia time, 'Y-m-d H:i'), e.g. the daily posts: three a day at fixed hours.
                'published_at' => $status !== 'published' ? null
                    : (isset($post['publish_at']) ? Carbon::parse($post['publish_at'], 'Europe/Sofia')->utc() : $dates[$i]),
                // SEO полета по избор, вече като масив по език. Само зададените: старите миграции внасят статии, преди колоните да ги има.
            ] + array_intersect_key($post, array_flip(['meta_title', 'meta_description', 'focus_keyword'])));
            $added++;
        }

        return $added;
    }
}
