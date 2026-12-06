<?php

namespace App\Support\Outreach;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use App\Models\OutreachProspect;
use App\Models\OutreachSetting;
use App\Support\Reviews\ReviewReplyWriter;
use Illuminate\Support\Facades\Log;

/**
 * Личното първо писмо до бизнес: темата и наблюдението (частта между поздрава и подписа; поздравът, представянето, връзките, бутонът,
 * подписът и отписването са в рамката на писмото и не се пипат). Пише го Claude (anthropic-ai/sdk, както ReviewReplyWriter), когато има
 * ANTHROPIC_API_KEY и е включена настройката „Писма от Claude“ (outreach_settings full_autopilot.claude_letters). Текстът минава през
 * LetterValidator; при грешка от API, отказ, лимит за деня или нарушение на правилата Drafts::prepare остава с шаблонното писмо.
 * Разходът е ограничен: най-много creatium.outreach.letters.max_per_day заявки на ден и max_tokens на отговор.
 */
class LetterWriter
{
    private const SYSTEM = <<<'PROMPT'
You write the middle part of a short first email from Creatium Lab, a small agency for websites, visibility on Google and email campaigns, to the owner of a small local business. The email around your text is already fixed (greeting, one sentence that introduces Creatium Lab, links, a button, the signature and the unsubscribe footer). You write only the observation block and the subject line.

Rules:
- Write in the language named in the request. Bulgarian: plain, friendly, respectful, formal "вие". English: plain and friendly British English.
- Use only the facts inside <facts>. Invent nothing. No numbers other than those in the facts, no claims about their traffic, customers, competitors, rankings or revenue, no prices, discounts or guarantees, and no promises about results or positions.
- No flattery, no hype, no exclamation marks, no emojis.
- Copy rule: never use dashes (– or — or a spaced hyphen) except the list marker "– " at the very start of a list line, and never use colons except in clock times. Never write "free consultation" (the free site check is fine to mention).
- No links, no email addresses and no words about unsubscribing.
- Structure of the observation, 70 to 150 words in total: one intro paragraph of one or two sentences that names the business and what we looked at; then 2 or 3 lines, each starting with "– ", each with the finding in one sentence and what it means for a customer in a second sentence; then one closing sentence that leads into what follows in the email (see the offer line).
- Write numbers as words unless the number appears in the facts.
- Subject: at most 60 characters, no colon, no dash, plain and specific to this business, no clickbait.

Reply with JSON only, no preface and no code fence: {"subject": "...", "observation": "..."}. Separate the lines of the observation with \n.
PROMPT;

    /** @var array{input: int, output: int} */
    protected array $lastUsage = ['input' => 0, 'output' => 0];

    /** Включено ли е: ключ за Claude и настройката „Писма от Claude“. */
    public static function enabled(): bool
    {
        return ReviewReplyWriter::usesClaude() && FullAutopilot::settings()['claude_letters'];
    }

    /** Колко заявки към Claude са направени днес (София), и токените им. @return array{date: string, calls: int, input: int, output: int} */
    public static function usage(): array
    {
        $today = now('Europe/Sofia')->toDateString();
        $saved = (array) OutreachSetting::get('letter_usage', []);

        return ($saved['date'] ?? null) === $today ? $saved + ['calls' => 0, 'input' => 0, 'output' => 0] : ['date' => $today, 'calls' => 0, 'input' => 0, 'output' => 0];
    }

    public static function withinBudget(): bool
    {
        return self::usage()['calls'] < (int) config('creatium.outreach.letters.max_per_day');
    }

    private static function record(array $tokens): void
    {
        $u = self::usage();
        OutreachSetting::put('letter_usage', ['date' => $u['date'], 'calls' => $u['calls'] + 1, 'input' => $u['input'] + $tokens['input'], 'output' => $u['output'] + $tokens['output']]);
    }

    /**
     * Писмо от Claude или null (нищо не е записано): няма достатъчно факти, дневният лимит е достигнат, API грешка, отказ, лош отговор
     * или нарушение на правилата.
     *
     * @return array{subject: string, observation: string}|null
     */
    public function write(OutreachProspect $prospect): ?array
    {
        $facts = self::facts($prospect);
        if ($facts === [] || ! self::withinBudget()) {
            return null;
        }

        try {
            $raw = $this->askClaude(self::SYSTEM, $this->prompt($prospect, $facts));
        } catch (AnthropicException $e) {
            Log::warning('Outreach letter via Claude failed', ['prospect_id' => $prospect->id, 'error' => $e->getMessage()]);
            self::record($this->lastUsage);

            return null;
        } catch (\Throwable $e) {
            Log::warning('Outreach letter via Claude failed', ['prospect_id' => $prospect->id, 'error' => $e->getMessage()]);

            return null;
        }
        self::record($this->lastUsage);

        $letter = self::parse((string) $raw);
        if (! $letter) {
            Log::info('Outreach letter from Claude was not usable', ['prospect_id' => $prospect->id]);

            return null;
        }
        $problems = LetterValidator::check($letter['subject'], $letter['observation'], LetterValidator::context($prospect));
        if ($problems !== []) {
            Log::info('Outreach letter from Claude rejected by the validator', ['prospect_id' => $prospect->id, 'problems' => $problems]);

            return null;
        }

        return $letter;
    }

    /** @return array{subject: string, observation: string}|null */
    public static function parse(string $raw): ?array
    {
        $raw = trim($raw);
        if (preg_match('/\{.*\}/su', $raw, $m)) {
            $raw = $m[0];
        }
        $data = json_decode($raw, true);
        if (! is_array($data) || ! is_string($data['subject'] ?? null) || ! is_string($data['observation'] ?? null)) {
            return null;
        }
        $observation = trim(preg_replace('/\R{2,}/u', "\n", str_replace(["\r\n", "\\n"], "\n", $data['observation'])));
        $subject = trim(preg_replace('/\s+/u', ' ', $data['subject']));

        return $subject !== '' && $observation !== '' ? ['subject' => $subject, 'observation' => $observation] : null;
    }

    /** Реалните находки, най-много max_facts: от личния доклад, иначе от проверката на сайта. @return list<string> */
    public static function facts(OutreachProspect $prospect): array
    {
        $max = max(1, (int) config('creatium.outreach.letters.max_facts', 3));
        $english = $prospect->mailLanguage() === 'en';
        $facts = [];

        foreach (SiteReports::top($prospect, $max) as $item) {
            $facts[] = trim(rtrim((string) $item['title'], '.') . '. ' . (string) ($item['detail'] ?? ''));
        }
        if (count($facts) < $max) {
            foreach ((array) $prospect->findings as $finding) {
                if (count($facts) >= $max) {
                    break;
                }
                if ($english) {
                    $text = OutreachProspect::findingTextEn($finding);
                    $text && $facts[] = $text[0] . '. ' . $text[1];
                } else {
                    $facts[] = trim(rtrim((string) ($finding['title'] ?? ''), '.') . '. ' . (string) ($finding['detail'] ?? ''));
                }
            }
        }
        if ($facts !== [] && SiteReports::has($prospect)) {
            array_unshift($facts, ($english ? 'The overall result of our site check is ' : 'Общият резултат от проверката на сайта е ') . (int) $prospect->site_report['score'] . ($english ? ' out of 100.' : ' от 100.'));
            $facts = array_slice($facts, 0, $max + 1);
        }
        if ($facts === [] && $prospect->findings === []) {
            $facts[] = $english ? 'The site passed all our technical checks and is in good shape.' : 'Сайтът мина всички технически проверки и е в добро състояние.';
        }

        return array_values(array_filter($facts, fn ($f) => trim($f) !== ''));
    }

    private function prompt(OutreachProspect $prospect, array $facts): string
    {
        $english = $prospect->mailLanguage() === 'en';
        $offer = SiteReports::has($prospect)
            ? 'The email continues with a link to a personal page that shows the site check result. The closing sentence may say that the result is on a personal page below.'
            : 'The email continues with a link to our free site check. The closing sentence may say that the full check can be run free of charge below.';
        $category = \App\Support\Outreach\BusinessSearch::CATEGORIES[$prospect->industry]['label'] ?? $prospect->industry;
        $signers = array_filter(array_column(Mailboxes::usable(), 'signer'));

        return implode("\n", [
            'Language: ' . ($english ? 'English' : 'Bulgarian'),
            'Business: ' . $prospect->displayName(),
            'Website: ' . (SiteReports::domain($prospect) ?? 'not given'),
            'Industry: ' . ($category ?: 'not given'),
            'City: ' . ($prospect->city ?: 'not given'),
            'Owner first name: ' . ($prospect->first_name ?: 'not given (the greeting is added outside your text, do not greet)'),
            'Sender first name: ' . ($signers ? reset($signers) : 'the Creatium Lab team') . ' (the signature is added outside your text, do not sign)',
            'Offer line: ' . $offer,
            '',
            "<facts>\n- " . implode("\n- ", $facts) . "\n</facts>",
        ]);
    }

    /** Връща текста от Claude или null при отказ. Тук се подменя в тестовете. */
    protected function askClaude(string $system, string $prompt): ?string
    {
        $client = new Client(apiKey: config('services.anthropic.key'));

        $message = $client->beta->messages->create(
            model: config('services.anthropic.letter_model'),
            maxTokens: (int) config('creatium.outreach.letters.max_tokens'),
            system: $system,
            messages: [['role' => 'user', 'content' => $prompt]],
            outputConfig: ['effort' => 'low'],
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );
        $this->lastUsage = ['input' => (int) ($message->usage->inputTokens ?? 0), 'output' => (int) ($message->usage->outputTokens ?? 0)];

        if ($message->stopReason === 'refusal') {
            return null;
        }
        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }

        return $text;
    }

    /**
     * Шаблонното писмо за пълния автопилот: същият текст като в „За одобрение“, но с най-много три находки (по-кратко), кратка тема
     * и без двоеточие, за да мине проверката. Връща null, ако няма от какво да се напише.
     *
     * @return array{subject: string, observation: string}|null
     */
    public static function template(OutreachProspect $prospect): ?array
    {
        $copy = $prospect->replicate();
        $findings = $prospect->findings;
        if (is_array($findings)) {
            if ($prospect->mailLanguage() === 'en') {
                $findings = array_values(array_filter($findings, fn ($f) => OutreachProspect::findingTextEn($f) !== null));
            }
            $copy->findings = array_slice($findings, 0, max(1, (int) config('creatium.outreach.letters.max_facts', 3)));
        }
        $observation = $copy->suggestedObservation();
        if ($observation === '') {
            return null;
        }
        // „Препоръчвам ви проста проверка: потърсете ...“ има двоеточие, което правилата на собствениците не допускат.
        $observation = preg_replace('/проста проверка:\s+(\p{L})/u', 'проста проверка. ${1}', $observation) ?? $observation;
        $observation = preg_replace_callback('/проста проверка\. (\p{Ll})/u', fn ($m) => 'проста проверка. ' . mb_strtoupper($m[1]), $observation) ?? $observation;

        $max = (int) config('creatium.outreach.full_autopilot.subject_max', 60);
        $english = $prospect->mailLanguage() === 'en';
        $host = SiteReports::domain($prospect);
        $candidates = [
            $prospect->defaultSubject(),
            $host ? ($english ? 'Findings from checking ' . $host : 'Проверка на сайта ' . $host) : null,
            $english ? 'Findings from checking your website' : 'Резултати от проверка на сайта ви',
        ];
        $subject = collect($candidates)->filter()->first(fn ($s) => mb_strlen($s) <= $max) ?? $candidates[2];

        return ['subject' => $subject, 'observation' => $observation];
    }
}
