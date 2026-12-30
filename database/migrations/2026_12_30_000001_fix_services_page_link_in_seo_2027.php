<?php

use App\Models\Post;
use Illuminate\Database\Migrations\Migration;

// The English „SEO in 2027“ article links to the services page article by the slug from our files; on the live site that article has another English slug (404).
return new class extends Migration
{
    public function up(): void
    {
        $slug = Post::where('slug->bg', 'kak-da-napishete-stranitsa-uslugi')->first()?->tr('slug', 'en');
        $post = Post::where('slug->bg', 'seo-prez-2027-kakvo-se-promenya')->first();
        if (! $slug || ! $post) {
            return;
        }

        $body = (array) $post->body;
        $body['en'] = str_replace('](/en/blog/how-to-write-a-services-page)', "](/en/blog/$slug)", $body['en'] ?? '');
        $post->body = $body;
        $post->timestamps = false; // the date is the public „Обновено“
        $post->save();
    }

    public function down(): void
    {
    }
};
