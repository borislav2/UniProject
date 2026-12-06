<?php

namespace App\Support\Outreach\Replies;

interface InboxFactory
{
    /** @param array{host: string, port: int, encryption: string, username: ?string, password: ?string} $imap */
    public function make(array $imap): Inbox;
}
