<?php

namespace App\Mail;

use Illuminate\Mail\Mailables\Content;

/**
 * Второ и последно писмо до бизнес, който не е отговорил на първото: кратко напомняне със същия подател,
 * линк за отписване и проследяване на кликовете. Темата е „Re: “ + темата на първото писмо.
 */
class OutreachFollowUpMail extends OutreachMail
{
    public function content(): Content
    {
        $english = $this->language() === 'en';
        $team = str_contains((string) ($this->data['sender'] ?? ''), 'Creatium');
        // A neutral reminder line: the variant lines may name findings, and the reminder keeps them in the report.
        $first = $english
            ? 'Following up on ' . ($team ? 'our' : 'my') . ' email of ' . ($this->data['first_date'] ?? '') . ' about the website of ' . $this->prospect->displayName() . '.'
            : ($team ? 'Връщаме се към писмото си от ' : 'Връщам се към писмото си от ') . ($this->data['first_date'] ?? '') . ' за сайта на ' . $this->prospect->displayName() . '.';

        return new Content(view: $english ? 'emails.outreach-en-followup' : 'emails.outreach-followup', text: $english ? 'emails.outreach-en-followup-text' : 'emails.outreach-followup-text', with: [
            'issueCount' => $this->issueCount(),
            'checkLead' => [$first],
            'checkHighlight' => null,
            'checkLast' => true,
            'data' => $this->data,
            'reportUrl' => $this->reportUrl(),
            'links' => $this->links(),
            'plain' => self::targets($this->language()),
            'prospect' => $this->prospect,
            'unsubscribeUrl' => $this->unsubscribeUrl(),
        ]);
    }
}
