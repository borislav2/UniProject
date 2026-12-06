<?php

namespace App\Support\Outreach\Replies;

/** Свързва се през IMAP с чист PHP клиент (webklex/php-imap), без ext-imap, който липсва от PHP 8.4. */
class WebklexInboxFactory implements InboxFactory
{
    public function make(array $imap): Inbox
    {
        return new WebklexInbox($imap);
    }
}
