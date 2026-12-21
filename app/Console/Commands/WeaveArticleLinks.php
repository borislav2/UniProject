<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\Seo\ArticleLinks2026;
use App\Support\Seo\PostRevisions;
use Illuminate\Console\Command;

class WeaveArticleLinks extends Command
{
    protected $signature = 'creatium:weave-article-links {--apply : Вмъква абзаците (първо пази копие)} {--restore : Връща последното копие на всяка засегната статия} {--revision= : Номер на копие за --restore}';

    protected $description = 'Вътрешни връзки в шест статии. Без опции само преглед, нищо не се записва.';

    public function handle(): int
    {
        if ($this->option('restore')) {
            foreach (array_keys(ArticleLinks2026::data()) as $slug) {
                $post = Post::query()->where('slug->bg', $slug)->first();
                $found = $post ? PostRevisions::restore($post, $this->option('revision') ?: null) : null;
                $found && $found['label'] === 'article-links-2026'
                    ? $this->info("$slug  върнато копие {$found['id']}")
                    : $this->line("$slug  няма копие от тази команда");
            }

            return self::SUCCESS;
        }

        $plan = ArticleLinks2026::plan();
        foreach ($plan as $row) {
            $this->line(sprintf('%-45s %s  %s', $row['slug'], $row['locale'], $row['status']));
            if ($row['status'] === 'add') {
                $this->line('    + '.$row['text']);
            }
        }
        $todo = collect($plan)->where('status', 'add')->count();
        if (! $this->option('apply')) {
            $this->comment("Само преглед. Нищо не е записано. $todo абзаца за вмъкване. За запис добавете --apply.");

            return self::SUCCESS;
        }
        $ids = ArticleLinks2026::apply($plan);
        foreach ($ids as $slug => $id) {
            $this->info("$slug  записано, копие $id");
        }
        $this->line('Връщане  php artisan creatium:weave-article-links --restore');

        return self::SUCCESS;
    }
}
