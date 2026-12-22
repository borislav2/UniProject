<?php

namespace App\Console\Commands;

use App\Models\ContentBlock;
use App\Models\Post;
use App\Support\Subscription\ContentOverlay;
use Illuminate\Console\Command;

class SubscriptionAudit extends Command
{
    protected $signature = 'creatium:subscription-audit';

    protected $description = 'Само чете: админ записи и статии със стари цени, имена или обещания, преди новият модел да се включи';

    public function handle(): int
    {
        $found = 0;
        foreach (ContentBlock::query()->orderBy('key')->get() as $block) {
            $json = json_encode($block->value, JSON_UNESCAPED_UNICODE);
            if ($block->key === 'seo:packages' || preg_match(ContentOverlay::STALE, $json)) {
                $this->line("content_blocks  {$block->key}  {$block->locale}" . ($block->key === 'seo:packages' ? '  (при новия модел не се ползва)' : ''));
                $found++;
            }
        }
        foreach (Post::query()->orderBy('id')->get() as $post) {
            if (preg_match(ContentOverlay::STALE, json_encode([$post->body, $post->excerpt ?? null, $post->meta_description ?? null], JSON_UNESCAPED_UNICODE))) {
                $this->line('posts  ' . $post->tr('slug', 'bg'));
                $found++;
            }
        }
        $this->info("За преглед: $found");

        return self::SUCCESS;
    }
}
