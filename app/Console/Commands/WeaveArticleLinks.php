<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\Seo\ArticleLinks2026;
use App\Support\Seo\PostRevisions;
use Illuminate\Console\Command;

class WeaveArticleLinks extends Command
{
    protected $signature = 'creatium:weave-article-links {--apply : Вмъква абзаците (първо пази копие)} {--restore : Връща последното копие на всяка засегната статия} {--revision= : Номер на копие за --restore} {--set=phase1 : Набор връзки (phase1 или phase21)}';

    protected $description = 'Вътрешни връзки в статии (наборите phase1 и phase21). Без опции само преглед, нищо не се записва.';

    public function handle(): int
    {
        $set = (string) $this->option('set');
        if (! isset(ArticleLinks2026::SETS[$set])) {
            $this->error('Непознат набор. Наличните са '.implode(', ', array_keys(ArticleLinks2026::SETS)).'.');

            return self::FAILURE;
        }

        if ($this->option('restore')) {
            foreach (array_keys(ArticleLinks2026::data($set)) as $slug) {
                $post = Post::query()->where('slug->bg', $slug)->first();
                $found = $post ? PostRevisions::restore($post, $this->option('revision') ?: null, ArticleLinks2026::label($set)) : null;
                $found
                    ? $this->info("$slug  върнато копие {$found['id']}")
                    : $this->line("$slug  няма копие от тази команда");
            }

            return self::SUCCESS;
        }

        $plan = ArticleLinks2026::plan($set);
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
        $ids = ArticleLinks2026::apply($plan, $set);
        foreach ($ids as $slug => $id) {
            $this->info("$slug  записано, копие $id");
        }
        $this->line('Връщане  php artisan creatium:weave-article-links --set='.$set.' --restore');

        return self::SUCCESS;
    }
}
