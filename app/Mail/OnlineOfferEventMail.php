<?php

namespace App\Mail;

use App\Models\ClientOffer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Известие до екипа, че клиент е приел онлайн офертата или е задал въпрос по нея (винаги на български). */
class OnlineOfferEventMail extends Mailable
{
    public function __construct(public ClientOffer $offer, public string $event, public ?string $message = null)
    {
    }

    public function envelope(): Envelope
    {
        $what = $this->event === 'accepted' ? 'Приета оферта' : 'Въпрос по оферта';

        return new Envelope(subject: $what . ', ' . $this->offer->label());
    }

    public function content(): Content
    {
        return new Content(text: 'emails.online-offer-team', with: [
            'offer' => $this->offer, 'event' => $this->event, 'message' => $this->message,
            'adminUrl' => $this->offer->project_id ? route('admin.projects.show', $this->offer->project_id) : route('admin.client-emails.index'),
        ]);
    }
}
