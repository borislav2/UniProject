<?php

namespace App\Console\Commands;

use App\Support\Seo\PostPlaceholders;
use App\Support\Seo\PostRevisions;
use App\Support\Seo\PriceArticle2026;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class UpdatePriceArticle extends Command
{
    protected $signature = 'creatium:update-price-article {--apply : Записва новия текст (първо пази копие)} {--restore : Връща последното копие} {--revision= : Номер на копие за --restore} {--force : Записва пак, дори текстът вече да е нов}';

    protected $description = 'Нов текст на статията за цената на сайт. Без опции само преглед, нищо не се записва.';

    public function handle(): int
    {
        $post = PriceArticle2026::post();
        if (! $post) {
            $this->error('Няма статия с адрес '.PriceArticle2026::SLUG.'.');

            return self::FAILURE;
        }

        if ($this->option('restore')) {
            $found = PostRevisions::restore($post, $this->option('revision') ?: null, PriceArticle2026::LABEL);
            if (! $found) {
                $this->error('Няма такова копие. Налични: '.implode(', ', array_column(PostRevisions::all($post), 'id')));

                return self::FAILURE;
            }
            $this->info("Върнато копие {$found['id']} ({$found['label']}), адресът, авторът и датата на публикуване не са пипани.");

            return self::SUCCESS;
        }

        $plan = PriceArticle2026::plan($post);
        $this->line('Статия '.PriceArticle2026::SLUG.', публикувана '.$post->published_at?->format('d.m.Y').', обновена '.$post->updated_at?->format('d.m.Y H:i'));
        foreach ($plan as $locale => $fields) {
            $this->newLine();
            $this->info(strtoupper($locale));
            foreach (['title', 'meta_title', 'meta_description'] as $f) {
                $this->line("  $f");
                $this->line('    било  '.($fields[$f]['old'] ?? '(празно)'));
                $this->line('    ще е  '.$fields[$f]['new']);
            }
            $this->line('  думи в тялото  '.$this->words((string) $fields['body']['old']).' -> '.$this->words(PostPlaceholders::expand($fields['body']['new'], $locale)));
            // преглед във файлове
            $dir = storage_path('app/seo-previews');
            File::ensureDirectoryExists($dir);
            $md = PostPlaceholders::expand($fields['body']['new'], $locale);
            File::put("$dir/".PriceArticle2026::SLUG.".$locale.md", $md);
            File::put("$dir/".PriceArticle2026::SLUG.".$locale.html", Str::markdown($md, ['html_input' => 'strip']));
            $this->line("  преглед  storage/app/seo-previews/".PriceArticle2026::SLUG.".$locale.md и .html");
        }

        if (! $this->option('apply')) {
            $this->newLine();
            $this->comment('Само преглед. Нищо не е записано. За запис добавете --apply, за връщане --restore.');

            return self::SUCCESS;
        }
        if (PriceArticle2026::applied($post) && ! $this->option('force')) {
            $this->warn('Новият текст вече е записан. Добавете --force, ако искате да го запишете пак.');

            return self::FAILURE;
        }
        $id = PriceArticle2026::apply($post);
        $this->info("Записано. Копие на стария текст {$id}. Връщане  php artisan creatium:update-price-article --restore --revision={$id}");

        return self::SUCCESS;
    }

    private function words(string $text): int
    {
        return count(preg_split('/\s+/u', trim(strip_tags(Str::markdown($text, ['html_input' => 'strip']))), -1, PREG_SPLIT_NO_EMPTY));
    }
}
