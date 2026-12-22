<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\Seo\ArticleEdits;
use App\Support\Seo\PostPlaceholders;
use App\Support\Seo\PostRevisions;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ApplyArticleEdits extends Command
{
    protected $signature = 'creatium:apply-article-edits {--apply : Записва (първо пази копие)} {--restore : Връща последното копие на тази команда} {--revision= : Номер на копие за --restore} {--set=task1 : task1, subscription или intent}';

    protected $description = 'Статията за бюджета на малък бизнес и връзка от „какво трябва да има сайтът“. Без опции само преглед.';

    public function handle(): int
    {
        $set = (string) $this->option('set');
        if (! isset(ArticleEdits::SETS[$set])) {
            $this->error('Непознат набор. Има task1, subscription и intent.');

            return self::FAILURE;
        }
        if ($this->option('restore')) {
            foreach (array_keys(ArticleEdits::data($set)) as $slug) {
                $post = Post::query()->where('slug->bg', $slug)->first();
                $found = $post ? PostRevisions::restore($post, $this->option('revision') ?: null, ArticleEdits::SETS[$set][1]) : null;
                $found ? $this->info("$slug  върнато копие {$found['id']}") : $this->line("$slug  няма копие от тази команда");
            }

            return self::SUCCESS;
        }

        $plan = ArticleEdits::plan($set);
        $dir = storage_path('app/seo-previews');
        File::ensureDirectoryExists($dir);
        foreach ($plan as $row) {
            $this->line(sprintf('%-48s %s  %s', $row['slug'], $row['locale'], $row['status']));
            if ($row['status'] === 'change') {
                // преглед: сегашният и новият текст (както ще се покаже) в отделни файлове за diff
                foreach ($row['fields'] as $field => $value) {
                    $this->line("    $field ще е  $value");
                }
                $base = "$dir/{$row['slug']}.{$row['locale']}";
                File::put("$base.old.md", $row['old']);
                File::put("$base.new.md", PostPlaceholders::expand($row['body'] ?? $row['old'], $row['locale']));
                $this->line("    diff -u storage/app/seo-previews/{$row['slug']}.{$row['locale']}.old.md storage/app/seo-previews/{$row['slug']}.{$row['locale']}.new.md");
            }
        }
        $todo = collect($plan)->where('status', 'change')->count();
        if (! $this->option('apply')) {
            $this->comment("Само преглед. Нищо не е записано. $todo езикови версии за промяна. За запис добавете --apply.");

            return self::SUCCESS;
        }
        foreach (ArticleEdits::apply($plan, $set) as $slug => $id) {
            $this->info("$slug  записано, копие $id");
        }
        $this->line('Връщане  php artisan creatium:apply-article-edits --restore');

        return self::SUCCESS;
    }
}
