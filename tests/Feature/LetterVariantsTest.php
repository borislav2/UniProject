<?php

namespace Tests\Feature;

use App\Mail\OutreachFollowUpMail;
use App\Models\OutreachProspect;
use App\Support\Outreach\Drafts;
use App\Support\Outreach\FullAutopilot;
use App\Support\Outreach\LetterValidator;
use App\Support\Outreach\LetterVariants;
use App\Support\Outreach\LetterWriter;
use App\Support\Outreach\Replies\ReplyClassifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Писмата от шаблони (LetterVariants, config/outreach_letters.php): без API и без разходи. Всяка част и всяка комбинация от тема, начало,
 * находка, подсказка по бранш и затваряне минава LetterValidator на български и английски; изборът е определен от номера на бизнеса.
 */
class LetterVariantsTest extends TestCase
{
    use RefreshDatabase;

    private const NAME = ['bg' => 'Лилия', 'en' => 'Brightside'];

    private const SITE = ['bg' => 'lilia.bg', 'en' => 'brightside.co.uk'];

    private const TITLES = [
        'down' => 'Сайтът не се отваря', 'https' => 'Сайтът не работи през HTTPS', 'http_redirect' => 'Адресът с http не води към https', 'speed' => 'Сървърът отговаря бавно (1,9 s)',
        'title' => 'Няма заглавие за Google', 'title_weak' => 'Заглавието за Google е с неподходяща дължина (80 знака)', 'description' => 'Няма описание за Google',
        'description_weak' => 'Описанието за Google е с неподходяща дължина (30 знака)', 'h1' => 'Няма основно заглавие (H1)', 'viewport' => 'Не е настроен за телефон',
        'indexing' => 'Сайтът е скрит от Google', 'ai' => 'AI асистентите са спрени', 'sitemap' => 'Няма карта на сайта (sitemap)',
        'schema' => 'Няма данни за бизнеса за Google и AI (schema)', 'og' => 'Не е настроено как изглежда при споделяне', 'tel' => 'Няма телефон за обаждане с едно докосване',
        'alt' => 'Снимки без описание (3 от 10)',
    ];

    private function prospect(string $lang = 'bg', array $keys = ['viewport', 'description', 'alt'], array $over = [], int $id = 7): OutreachProspect
    {
        $findings = array_map(fn ($k) => ['title' => self::TITLES[$k], 'detail' => 'x', 'status' => in_array($k, ['viewport', 'description', 'https', 'title', 'indexing', 'down'], true) ? 'fail' : 'warn'], $keys);
        $p = (new OutreachProspect)->forceFill($over + [
            'company' => self::NAME[$lang], 'website' => 'https://www.' . self::SITE[$lang], 'email' => 'info@' . self::SITE[$lang], 'status' => 'new', 'email_status' => 'published',
            'country' => $lang === 'bg' ? 'bg' : 'gb', 'language' => $lang, 'city' => $lang === 'bg' ? 'Варна' : 'Leeds', 'industry' => $lang === 'bg' ? 'restaurant' : 'dentist',
            'findings' => $findings,
        ]);
        $p->id = $id;

        return $p;
    }

    /** @return array<string, string> */
    private function vars(string $lang, bool $city = true): array
    {
        return [
            'business' => self::NAME[$lang], 'site' => self::SITE[$lang], 'city' => $city ? 'Варна' : '', 'in_city' => $city ? ($lang === 'bg' ? 'във Варна' : 'in Leeds') : '',
            'sender' => '', 'search' => $lang === 'bg' ? 'потърсите в Google „ресторант Варна“' : 'search Google for "dentist Leeds"',
            'search_phrase' => $lang === 'bg' ? '„ресторант Варна“' : '"dentist Leeds"',
        ];
    }

    private function check(string $lang, string $subject, string $body, bool $length = true): array
    {
        return LetterValidator::check($subject, $body, ['names' => [self::NAME[$lang], self::SITE[$lang]], 'numbers' => []], $length);
    }

    /** @return list<array{0: string, 1: string}> всички формулировки на находките като [ключ, текст] */
    private function sentences(string $lang): array
    {
        $out = [];
        foreach (config("outreach_letters.$lang.findings") as $key => $options) {
            foreach ($options as [$title, $detail]) {
                $out[] = [$key, '– ' . $title . ' ' . $detail];
            }
        }

        return $out;
    }

    /** @return list<string> */
    private function hooks(string $lang): array
    {
        return array_merge([''], ...array_values(config("outreach_letters.$lang.hooks")));
    }

    private function words(string $text): int
    {
        return preg_match_all('/[\p{L}\p{N}]+(?:[\'’\-][\p{L}\p{N}]+)*/u', $text);
    }

    public function test_the_library_has_the_required_variety(): void
    {
        foreach (['bg', 'en'] as $lang) {
            $c = LetterVariants::counts($lang);
            $this->assertGreaterThanOrEqual(6, $c['subjects']);
            $this->assertLessThanOrEqual(8, $c['subjects']);
            $this->assertGreaterThanOrEqual(6, $c['openings']);
            $this->assertLessThanOrEqual(8, $c['openings']);
            $this->assertGreaterThanOrEqual(10, $c['finding_keys']);
            $this->assertGreaterThanOrEqual(4, $c['followups']);
            $this->assertLessThanOrEqual(5, $c['followups']);
            $this->assertCount(10, config("outreach_letters.$lang.hooks"), 'one hook set per industry site');
            foreach (config("outreach_letters.$lang.findings") as $key => $options) {
                $this->assertGreaterThanOrEqual(2, count($options), $key);
                $this->assertLessThanOrEqual(3, count($options), $key);
            }
            foreach (config("outreach_letters.$lang.hooks") as $slug => $options) {
                $this->assertContains($slug, collect(config('creatium.demos'))->pluck('slug')->all());
                $this->assertGreaterThanOrEqual(1, count($options));
            }
            $this->assertGreaterThanOrEqual(4, count(config("outreach_letters.$lang.closings_report")));
            $this->assertLessThanOrEqual(6, count(config("outreach_letters.$lang.closings_report")));
            $this->assertGreaterThanOrEqual(4, count(config("outreach_letters.$lang.closings_check")));
            $this->assertLessThanOrEqual(6, count(config("outreach_letters.$lang.closings_check")));
        }
    }

    public function test_every_part_alone_passes_the_rules_in_both_languages(): void
    {
        foreach (['bg', 'en'] as $lang) {
            $d = config("outreach_letters.$lang");
            foreach ([true, false] as $city) {
                $v = $this->vars($lang, $city);
                foreach ([...$d['subjects'], ...$d['subjects_clean'], $d['subject_fallback']] as $subject) {
                    $text = LetterVariants::render($subject, $v);
                    $this->assertSame([], $this->check($lang, $text, 'Тест', false), $text);
                    $this->assertLessThanOrEqual(60, mb_strlen($text), $text);
                }
                $parts = [...$d['openings'], ...$d['clean_openings'], ...$d['clean_bridges'], ...$d['closings_report'], ...$d['closings_check'], ...$d['fillers']];
                foreach ($parts as $part) {
                    if (! $city && str_contains($part, '{in_city}')) {
                        continue;
                    }
                    $text = LetterVariants::render($part, $v);
                    $this->assertStringNotContainsString('{', $text);
                    $this->assertSame([], $this->check($lang, 'Тема', $text, false), $text);
                }
            }
            foreach ($this->sentences($lang) as [$key, $line]) {
                $this->assertSame([], $this->check($lang, 'Тема', $line, false), $line);
                // заглавието е едно изречение (пощата го прави получер), остава въздействие
                $this->assertSame(2, count(preg_split('/(?<=[.!?])\s+/u', ltrim($line, '– '), 2)), $line);
            }
            foreach ($this->hooks($lang) as $hook) {
                $this->assertSame([], $this->check($lang, 'Тема', $hook ?: 'Тест', false), $hook);
            }
            foreach ($d['followups'] as $variant) {
                foreach ($variant as $line) {
                    $text = LetterVariants::render($line, $v + ['date' => '03.12', 'finding' => 'Няма заглавие за Google']);
                    $this->assertStringNotContainsString('{', $text);
                    $this->assertSame([], LetterValidator::check('Тема', $text, ['names' => [self::NAME[$lang]], 'numbers' => ['03.12']], false), $text);
                }
            }
        }
    }

    /** Подсказката по бранш има слуг, който съществува като демо сайт, и всеки вид бизнес от търсенето е покрит. */
    public function test_industries_map_to_hooks(): void
    {
        foreach (['restaurant' => 'restorant', 'hotel' => 'kashta-za-gosti', 'hairdresser' => 'salon', 'fitness' => 'fitnes', 'dentist' => 'dentalen-centar', 'lawyer' => 'advokatska-kantora',
            'car_repair' => 'avtoservis', 'builder' => 'pokrivi', 'real_estate' => 'nedvizhimi-imoti', 'shop' => 'onlain-magazin'] as $industry => $slug) {
            $this->assertSame($slug, LetterVariants::industry($this->prospect('bg', ['viewport'], ['industry' => $industry])));
        }
        $this->assertNull(LetterVariants::industry($this->prospect('bg', ['viewport'], ['industry' => 'veterinary'])));
        $this->assertNull(LetterVariants::industry($this->prospect('bg', ['viewport'], ['industry' => null])));
    }

    /**
     * Всяка комбинация от тема, начало, подсказка и затваряне (с находка, която се върти през всички формулировки), и всяка находка с всяко начало и
     * затваряне, на един, два и три реда находки: LetterValidator (тирета, двоеточия, цифри, обещания, цени, връзки, 60 до 180 думи, тема до 60 знака).
     */
    public function test_every_combination_passes_the_validator(): void
    {
        $total = ['bg' => 0, 'en' => 0];
        foreach (['bg', 'en'] as $lang) {
            $d = config("outreach_letters.$lang");
            $v = $this->vars($lang);
            $sentences = array_column($this->sentences($lang), 1);
            $hooks = $this->hooks($lang);
            $closings = [...$d['closings_report'], ...$d['closings_check']];
            $n = count($sentences);
            $i = 0;

            foreach ($d['subjects'] as $subject) {
                $subject = LetterVariants::render($subject, $v);
                foreach ($d['openings'] as $opening) {
                    foreach ($hooks as $hook) {
                        foreach ($closings as $closing) {
                            $lines = [$opening, $sentences[$i % $n], ...($i % 3 > 0 ? [$sentences[($i + 7) % $n]] : []), ...($i % 3 > 1 ? [$sentences[($i + 13) % $n]] : []), ...($hook === '' ? [] : [$hook]), $closing];
                            $i++;
                            $problems = $this->check($lang, $subject, LetterVariants::render(implode("\n", $lines), $v));
                            $total[$lang]++;
                            if ($problems !== []) {
                                $this->fail("$lang: " . implode(',', $problems) . "\n" . $subject . "\n" . implode("\n", $lines));
                            }
                        }
                    }
                }
            }

            // Всяка находка на всяка позиция, с всички начала, затваряния и три подсказки.
            foreach ($sentences as $s => $sentence) {
                foreach ($d['openings'] as $opening) {
                    foreach ($closings as $closing) {
                        foreach ([0, 5, 17] as $h) {
                            for ($count = 1; $count <= 3; $count++) {
                                $lines = [$opening, $sentence, ...($count > 1 ? [$sentences[($s + 1) % $n]] : []), ...($count > 2 ? [$sentences[($s + 2) % $n]] : []), ...($hooks[$h] === '' ? [] : [$hooks[$h]]), $closing];
                                $problems = $this->check($lang, 'Тема', LetterVariants::render(implode("\n", $lines), $v));
                                $total[$lang]++;
                                if ($problems !== []) {
                                    $this->fail("$lang: " . implode(',', $problems) . "\n" . implode("\n", $lines));
                                }
                            }
                        }
                    }
                }
            }
        }

        $this->assertGreaterThan(20000, $total['bg']);
        $this->assertGreaterThan(20000, $total['en']);
    }

    /** Точните граници на дължината за всички комбинации: най-краткото и най-дългото писмо са вътре в 60 до 180 думи. */
    public function test_the_length_holds_for_the_shortest_and_longest_possible_letter(): void
    {
        foreach (['bg', 'en'] as $lang) {
            $d = config("outreach_letters.$lang");
            $v = $this->vars($lang);
            $count = fn (string $t) => $this->words(LetterVariants::render($t, array_map(fn () => 'Бизнесът', $v) + ['city' => 'Варна']));
            $sentence = fn (array $p) => $this->words($p[0] . ' ' . $p[1]);
            $sizes = [];
            foreach ($d['findings'] as $options) {
                foreach ($options as $p) {
                    $sizes[] = $sentence($p);
                }
            }
            sort($sizes);
            $openings = array_map($count, $d['openings']);
            $closings = array_map($count, [...$d['closings_report'], ...$d['closings_check']]);
            $hooks = array_map(fn ($t) => $this->words($t), array_filter($this->hooks($lang)));
            $fillers = array_map($count, $d['fillers']);

            // Най-късо: най-късо начало, една находка, без подсказка, най-късо затваряне. Под 66 думи letter() добавя допълнение.
            $shortest = min($openings) + $sizes[0] + min($closings);
            $this->assertGreaterThanOrEqual(60, $shortest + ($shortest < 66 ? min($fillers) : 0));
            $longest = max($openings) + array_sum(array_slice($sizes, -3)) + max($hooks) + max($closings);
            $this->assertLessThanOrEqual(180, $longest);
            $this->assertLessThanOrEqual(180, 65 + max($fillers) + max($closings));
        }
    }

    public function test_real_letters_for_one_two_and_three_findings_pass_in_both_languages(): void
    {
        foreach (['bg', 'en'] as $lang) {
            foreach ([['viewport'], ['https', 'title'], ['viewport', 'description', 'alt'], ['indexing', 'ai', 'sitemap', 'og']] as $keys) {
                foreach (range(1, 60) as $id) {
                    foreach (['restaurant', 'dentist', null] as $industry) {
                        $p = $this->prospect($lang, $keys, ['industry' => $industry, 'city' => $id % 3 === 0 ? null : ($lang === 'bg' ? 'Варна' : 'Leeds')], $id);
                        $letter = LetterVariants::letter($p);
                        $this->assertNotNull($letter);
                        $this->assertSame([], LetterValidator::check($letter['subject'], $letter['observation'], LetterValidator::context($p)), $letter['subject'] . "\n" . $letter['observation']);
                        $this->assertLessThanOrEqual(3, substr_count($letter['observation'], '– '));
                        $this->assertGreaterThanOrEqual(1, substr_count($letter['observation'], '– '));
                        if ($id % 3 === 0) {
                            $this->assertStringNotContainsString(' Варна', $letter['observation']);
                        }
                    }
                }
            }
        }
    }

    public function test_the_selection_is_stable_per_prospect_and_differs_between_prospects(): void
    {
        foreach (['bg', 'en'] as $lang) {
            $letters = [];
            foreach (range(1, 80) as $id) {
                $a = LetterVariants::letter($this->prospect($lang, ['viewport', 'description', 'alt'], [], $id));
                $b = LetterVariants::letter($this->prospect($lang, ['viewport', 'description', 'alt'], [], $id));
                $this->assertSame($a, $b, 'the same prospect always gets the same letter');
                $letters[] = $a['subject'] . '|' . $a['observation'];
            }
            $this->assertGreaterThan(60, count(array_unique($letters)), 'different prospects mostly get different letters');
            $this->assertGreaterThanOrEqual(5, count(array_unique(array_map(fn ($l) => explode('|', $l)[0], $letters))), 'several subjects are in use');
        }
    }

    public function test_it_uses_the_most_concrete_findings_report_first_then_checks(): void
    {
        $p = $this->prospect('bg', ['alt', 'viewport', 'sitemap', 'og']);
        $keys = array_column(LetterVariants::findings($p), 'key');
        $this->assertSame(['viewport', 'og', 'alt'], $keys, 'fail first, then by how visible the problem is, at most three');

        $withReport = $this->prospect('bg', ['alt', 'viewport'], ['site_report' => [
            'score' => 41, 'checks' => [['key' => 'https', 'status' => 'fail', 'title' => 'Сайтът не работи през HTTPS', 'detail' => 'x'], ['key' => 'schema', 'status' => 'warn', 'title' => 'Няма данни', 'detail' => 'x']],
            'issues' => [['key' => 'no_title', 'severity' => 'error', 'count' => 3, 'examples' => []], ['key' => 'no_hsts', 'severity' => 'notice', 'count' => 1, 'examples' => []]],
        ]]);
        $this->assertSame(['https', 'title', 'schema'], array_column(LetterVariants::findings($withReport), 'key'));
        // само от доклада: към трите от него не се добавят находки от проверката
        $this->assertCount(3, LetterVariants::findings($withReport));
        $letter = LetterVariants::letter($withReport);
        $this->assertContains(true, array_map(fn ($o) => str_contains($letter['observation'], $o[0]), config('outreach_letters.bg.findings.https')));
    }

    public function test_hook_only_with_a_known_industry_and_city_only_with_a_known_city(): void
    {
        $hooks = array_merge(...array_values(config('outreach_letters.bg.hooks')));
        $with = LetterVariants::letter($this->prospect('bg', ['viewport'], ['industry' => 'dentist'], 3));
        $without = LetterVariants::letter($this->prospect('bg', ['viewport'], ['industry' => 'veterinary'], 3));
        $this->assertTrue(collect(config('outreach_letters.bg.hooks.dentalen-centar'))->contains(fn ($h) => str_contains($with['observation'], $h)));
        $this->assertFalse(collect($hooks)->contains(fn ($h) => str_contains($without['observation'], $h)));

        foreach (range(1, 40) as $id) {
            $noCity = LetterVariants::letter($this->prospect('bg', ['viewport'], ['city' => null], $id));
            $this->assertStringNotContainsString('Варна', $noCity['observation']);
            $this->assertStringNotContainsString('{', $noCity['observation']);
        }
        $in = collect(range(1, 40))->contains(fn ($id) => str_contains(LetterVariants::letter($this->prospect('bg', ['viewport'], ['city' => 'Варна'], $id))['observation'], 'във Варна'));
        $this->assertTrue($in, 'the city appears in some openings, with the right preposition');
        $this->assertTrue(collect(range(1, 40))->contains(fn ($id) => str_contains(LetterVariants::letter($this->prospect('bg', ['viewport'], ['city' => 'Пловдив'], $id))['observation'], 'в Пловдив')));
    }

    public function test_closings_follow_the_personal_report(): void
    {
        $plain = LetterVariants::letter($this->prospect('bg', ['viewport'], [], 2));
        $this->assertTrue(collect(config('outreach_letters.bg.closings_check'))->contains(fn ($c) => str_contains($plain['observation'], LetterVariants::render($c, ['business' => '']))));

        $p = $this->prospect('en', ['viewport'], ['site_report' => ['score' => 50, 'checks' => [['key' => 'viewport', 'status' => 'fail', 'title' => 'Не е настроен за телефон', 'detail' => 'x']], 'issues' => []]], 2);
        $letter = LetterVariants::letter($p);
        $this->assertTrue(collect(config('outreach_letters.en.closings_report'))->contains(fn ($c) => str_contains($letter['observation'], LetterVariants::render($c, ['business' => 'Brightside']))));
    }

    public function test_a_good_site_and_an_unchecked_site(): void
    {
        foreach (['bg', 'en'] as $lang) {
            $clean = $this->prospect($lang, [], ['findings' => []]);
            $letter = LetterVariants::letter($clean);
            $this->assertNotNull($letter);
            $this->assertStringNotContainsString('– ', $letter['observation']);
            $this->assertSame([], LetterValidator::check($letter['subject'], $letter['observation'], LetterValidator::context($clean)), $letter['observation']);

            // не е проверяван: няма какво да се твърди
            $this->assertNull(LetterVariants::letter($this->prospect($lang, [], ['findings' => null])));
        }
        // без сайт няма писмо
        $this->assertNull(LetterVariants::letter($this->prospect('bg', ['viewport'], ['website' => null])));
        // английско писмо с непозната находка (заглавие само на български) не се измисля
        $this->assertNull(LetterVariants::letter($this->prospect('en', [], ['findings' => [['title' => 'Нещо непознато', 'detail' => 'x', 'status' => 'fail']]])));
        // български с непозната находка: старият начин (заглавие и първо изречение)
        $unknown = LetterVariants::letter($this->prospect('bg', [], ['findings' => [['title' => 'Нещо непознато', 'detail' => 'Първо. Второ.', 'status' => 'fail']]]));
        $this->assertStringContainsString('– Нещо непознато. Първо.', $unknown['observation']);
    }

    public function test_the_follow_up_has_short_stable_variants(): void
    {
        $seen = [];
        foreach (['bg', 'en'] as $lang) {
            foreach (range(1, 60) as $id) {
                $p = $this->prospect($lang, ['viewport', 'description'], [], $id);
                $lines = LetterVariants::followUp($p, '03.12.2026');
                $this->assertSame($lines, LetterVariants::followUp($p, '03.12.2026'));
                $this->assertGreaterThanOrEqual(2, count($lines));
                $text = implode("\n", $lines);
                $this->assertStringNotContainsString('{', $text);
                $this->assertSame([], LetterValidator::check('Тема', $text, ['names' => [self::NAME[$lang], self::SITE[$lang]], 'numbers' => ['03.12', '2026']], false), $text);
                $this->assertLessThanOrEqual(75, $this->words($text));
                $seen[$lang][] = $text;
            }
            $this->assertGreaterThanOrEqual(4, count(array_unique($seen[$lang])));
            // без находка няма ред с находка
            $none = LetterVariants::followUp($this->prospect($lang, [], ['findings' => []], 3), '03.12.2026');
            $this->assertStringNotContainsString('„', implode(' ', $none));
            $this->assertGreaterThanOrEqual(2, count($none));
        }
    }

    public function test_the_follow_up_email_shows_the_variant_lines_and_keeps_the_legacy_text_without_them(): void
    {
        $p = $this->prospect('bg', ['viewport'], [], 5);
        $base = ['first_name' => 'Иван', 'sender' => 'Creatium Lab', 'first_date' => '03.12.2026', 'finding' => 'Не е настроен за телефон'];
        $mailbox = ['address' => 'box@send.test', 'name' => 'Creatium Lab'];
        $legacy = (new OutreachFollowUpMail($p, $base, 'Re: Тема', $mailbox))->render();
        $this->assertStringContainsString('Пишем ви отново накратко', $legacy);

        $lines = LetterVariants::followUp($p, '03.12.2026');
        $variant = (new OutreachFollowUpMail($p, $base + ['lines' => $lines], 'Re: Тема', $mailbox))->render();
        $this->assertStringNotContainsString('Пишем ви отново накратко', $variant);
        $this->assertStringContainsString($lines[0], html_entity_decode($variant, ENT_QUOTES));
        $this->assertStringContainsString('Запазете час за разговор', $variant);
    }

    // ---------------------------------------------------------------- без API

    private function fakeWriter(): LetterWriter
    {
        $writer = new class extends LetterWriter
        {
            public int $calls = 0;

            protected function askClaude(string $system, string $prompt): ?string
            {
                $this->calls++;

                return json_encode(['subject' => 'Проверка на сайта ви', 'observation' => 'Тест'], JSON_UNESCAPED_UNICODE);
            }
        };
        app()->instance(LetterWriter::class, $writer);

        return $writer;
    }

    private function draftable(): OutreachProspect
    {
        static $n = 0;
        $n++;

        return OutreachProspect::create([
            'email' => "info{$n}@lilia{$n}.test", 'company' => "Лилия {$n}", 'website' => "https://lilia{$n}.test", 'email_status' => 'published', 'status' => 'new', 'country' => 'bg',
            'language' => 'bg', 'city' => 'София', 'industry' => 'dentist', 'score' => 70, 'site_checked_at' => now(),
            'findings' => [['title' => 'Не е настроен за телефон', 'detail' => 'x', 'status' => 'fail'], ['title' => 'Няма описание за Google', 'detail' => 'x', 'status' => 'fail']],
        ]);
    }

    public function test_the_default_never_calls_the_api_even_with_a_key_and_the_full_autopilot_on(): void
    {
        config(['services.anthropic.key' => 'sk-test', 'creatium.outreach.full_autopilot.enabled' => true]);
        FullAutopilot::saveSettings(['enabled' => true]);
        $writer = $this->fakeWriter();

        $this->assertFalse(FullAutopilot::settings()['claude_letters'], 'templates are the default');
        $this->assertFalse(FullAutopilot::usesClaude());
        $this->assertFalse(LetterWriter::enabled());

        foreach (range(1, 6) as $i) {
            $p = $this->draftable();
            $this->assertTrue(Drafts::prepare($p));
            $p->refresh();
            $this->assertSame('template', $p->draft_source);
            $this->assertSame([], LetterValidator::check($p->draft_subject, $p->draft_observation, LetterValidator::context($p)), $p->draft_observation);
        }
        $this->assertSame(0, $writer->calls, 'no API call with the setting off');

        // тихият отговор също не вика API: без настройка класификаторът е по думи
        $classifier = new class extends ReplyClassifier
        {
            public int $calls = 0;

            protected function askClaude(string $system, string $prompt): ?string
            {
                $this->calls++;

                return '{"kind":"interested"}';
            }
        };
        $result = $classifier->classify(['from' => 'x@y.test', 'subject' => 'Re', 'auto_submitted' => null, 'failed_recipients' => null], 'Бихте ли обяснили как работи?');
        $this->assertSame('rules', $result['source']);
        $this->assertSame(0, $classifier->calls);
    }

    public function test_claude_is_used_only_with_the_explicit_setting_and_a_key(): void
    {
        config(['services.anthropic.key' => 'sk-test']);
        FullAutopilot::saveSettings(['claude_letters' => true]);
        $this->assertTrue(FullAutopilot::usesClaude());

        config(['services.anthropic.key' => null]);
        $this->assertFalse(FullAutopilot::usesClaude(), 'the setting alone is not enough without a key');
    }

    public function test_the_autopilot_screen_says_which_mode_is_on(): void
    {
        $html = view('admin.outreach._full-autopilot', ['full' => FullAutopilot::overview() + ['claude_key' => false]])->render();
        $this->assertStringContainsString('Писма от шаблони (без разходи)', $html);
        $this->assertStringContainsString('Писма от Claude (плаща се API)', $html);
        $this->assertStringContainsString('Без API ключ: шаблони и класификация по думи', $html);
    }

    public function test_the_writer_template_is_the_variant_library(): void
    {
        $p = $this->prospect('bg', ['viewport', 'description'], [], 9);
        $this->assertSame(LetterVariants::letter($p), LetterWriter::template($p));
    }
}
