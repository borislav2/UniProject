<?php

namespace App\Mail;

use App\Models\OutreachProspect;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Headers;

/** Отговор на Крео в същия разговор (Replies\ReplyAgent): кратък, открито от дигиталния асистент, с начин да се стигне до човек. */
class OutreachReplyMail extends OutreachMail
{
    public function __construct(OutreachProspect $prospect, array $data, string $subject, ?array $mailbox = null, private ?string $inReplyTo = null)
    {
        parent::__construct($prospect, $data, $subject, $mailbox);
    }

    public function headers(): Headers
    {
        $headers = parent::headers();
        $id = trim((string) $this->inReplyTo, " <>");
        // Само истински Message-ID: иначе разговорът не се нарежда, но писмото излиза.
        if (preg_match('/^[^\s<>@]+@[^\s<>@]+$/', $id)) {
            $headers->references([$id]);
            $headers->text(['In-Reply-To' => '<' . $id . '>']);
        }

        return $headers;
    }

    public function content(): Content
    {
        return new Content(view: 'emails.outreach-reply', text: 'emails.outreach-reply-text', with: [
            'paragraphs' => array_values(array_filter(array_map('trim', preg_split('/\R+/u', (string) $this->data['text']) ?: []))),
            'english' => $this->language() === 'en',
            'prospect' => $this->prospect,
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }
}
