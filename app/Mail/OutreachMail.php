<?php

namespace App\Mail;

use App\Models\OutreachProspect;
use App\Support\Outreach\LetterVariants;
use App\Support\Outreach\Signer;
use App\Support\Outreach\SiteReports;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Facades\URL;

/** Първо писмо до намерен бизнес. Кратко писмо без картинки (за да стига до входящата поща), с линк за отписване във всяко писмо. */
class OutreachMail extends Mailable
{
    /** $mailbox = кутията, от която тръгва писмото (адрес и име); без нея подателят е старата единична поща. */
    public function __construct(public OutreachProspect $prospect, public array $data, public string $mailSubject, protected ?array $mailbox = null)
    {
    }

    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('outreach.unsubscribe', ['prospect' => $this->prospect->id]);
    }

    public function envelope(): Envelope
    {
        // Без настроена поща (OUTREACH_MAIL_FROM) писмото не се изпраща (Outreach::configured()),
        // но прегледът в админа трябва да работи, затова тогава просто няма подател.
        $address = $this->fromAddress();
        if (blank($address)) {
            return new Envelope(subject: $this->mailSubject);
        }
        $from = new Address($address, $this->mailbox['name'] ?? config('creatium.outreach.from_name'));

        return new Envelope(from: $from, replyTo: [$from], subject: $this->mailSubject);
    }

    protected function fromAddress(): ?string
    {
        return $this->mailbox['address'] ?? config('creatium.outreach.from_address');
    }

    public function headers(): Headers
    {
        $address = $this->fromAddress();

        return new Headers(text: [
            'List-Unsubscribe' => '<' . $this->unsubscribeUrl() . '>' . (filled($address) ? ', <mailto:' . $address . '?subject=unsubscribe>' : ''),
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /**
     * Наблюдението, разделено за HTML писмото: редовете с „– “ или „- “ стават точки от списък
     * („Заглавие. Подробност“), останалите са обикновени абзаци. Ръчно написан текст без тирета остава само абзаци.
     *
     * @return array{intro: list<string>, items: list<array{title: string, detail: string}>, outro: list<string>}
     */
    public static function observationParts(string $observation): array
    {
        $parts = ['intro' => [], 'items' => [], 'outro' => []];
        foreach (preg_split('/\R/u', trim($observation)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^[–\-•]\s*(.+)$/u', $line, $m)) {
                [$title, $detail] = array_pad(preg_split('/(?<=[.!?])\s+/u', $m[1], 2), 2, '');
                $parts['items'][] = ['title' => rtrim($title, '.'), 'detail' => trim($detail)];
            } else {
                $parts[$parts['items'] ? 'outro' : 'intro'][] = $line;
            }
        }

        return $parts;
    }

    /** Езикът на писмото: bg или en (по пазара на бизнеса). */
    public function language(): string
    {
        return $this->prospect->mailLanguage();
    }

    /** Адресите, към които водят линковете в писмото (с utm), без проследяването. Английското писмо води към английския сайт. */
    public static function targets(string $language = 'bg'): array
    {
        $utm = '?' . http_build_query(['utm_source' => 'outreach', 'utm_medium' => 'email', 'utm_campaign' => 'first-email']);

        if ($language === 'en') {
            return [
                'site' => route('en.home') . $utm,
                'check' => route('en.site-check') . $utm,
                'booking' => route('en.contact') . $utm . '#konsultatsiya',
            ];
        }

        return [
            'site' => route('home') . $utm,
            'check' => route('site-check') . $utm,
            'booking' => route('contact') . $utm . '#konsultatsiya',
        ];
    }

    /**
     * Линковете в писмото минават през /o/{prospect}/{link} (подписан адрес), за да видим в админа дали бизнесът е кликнал.
     * Пиксел за отваряне няма: неточен е, вреди на доставката и иска съгласие.
     */
    public function links(): array
    {
        $check = route($this->language() === 'en' ? 'en.site-check' : 'site-check');
        $links = [];
        foreach (array_keys(self::targets()) as $key) {
            $links[$key] = URL::signedRoute('outreach.click', ['prospect' => $this->prospect->id, 'link' => $key]);
        }

        return $links + [
            'check_label' => preg_replace('#^https?://(www\.)?#', '', $check),
            'minutes' => config('creatium.booking.minutes'),
        ];
    }

    protected function reportUrl(): ?string
    {
        return SiteReports::has($this->prospect) ? SiteReports::url($this->prospect) : null;
    }

    /** Prefer the full audit, then the quick check. Never add overlapping results together. */
    public function issueCount(): int
    {
        // The English white label pitch names no findings; the Bulgarian letter to an agency does (LetterVariants::peerLetter).
        if ($this->prospect->isPartner() && $this->language() === 'en') {
            return 0;
        }

        // Only errors and warnings count: notices are optional polish and would inflate the number.
        $fromReport = SiteReports::has($this->prospect)
            ? collect(\App\Support\SiteCheck\SiteAudit::items($this->prospect->site_report + ['reachable' => true]))
                ->where('severity', '!=', 'notice')->count()
            : 0;

        return $fromReport
            ?: count($this->prospect->findings ?? [])
            ?: (int) filled($this->data['finding'] ?? null);
    }

    /** The opening of the short letter with an issue count: who we are, then the personal opening line if the draft has one. */
    protected function checkLead(array $parts): array
    {
        // The count follows right after, so a closing „Ето какво видяхме.“ of the opening would announce it twice.
        $opening = preg_replace('/\s+(?:Ето|Here (?:is|are))\b[^.]*\.$/u', '', (string) ($parts['intro'][0] ?? ''));

        return array_values(array_filter([Signer::intro((string) ($this->data['sender'] ?? ''), $this->language()), $opening]));
    }

    public function content(): Content
    {
        $english = $this->language() === 'en';
        $parts = self::observationParts($this->data['observation']);
        $count = $this->issueCount();
        if (! $count && $parts['items']) {
            // A manual list is not proof of any number of issues.
            $parts = ['intro' => [], 'items' => [], 'outro' => []];
        }

        return new Content(view: $english ? 'emails.outreach-en' : 'emails.outreach', text: $english ? 'emails.outreach-en-text' : 'emails.outreach-text', with: [
            'data' => $this->data,
            'reportUrl' => $this->reportUrl(),
            'parts' => $parts,
            'links' => $this->links(),
            'plain' => self::targets($this->language()),
            'prospect' => $this->prospect,
            'unsubscribeUrl' => $this->unsubscribeUrl(),
            'issueCount' => $count,
            'checkLead' => $count ? $this->checkLead($parts) : [],
            'checkHighlight' => $count ? ($parts['items'][0] ?? null) : null,
            'checkFix' => $count && $parts['items'] ? LetterVariants::fix($parts['items'][0]['title'], $this->language()) : null,
        ]);
    }
}
