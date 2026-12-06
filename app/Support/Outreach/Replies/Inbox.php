<?php

namespace App\Support\Outreach\Replies;

/**
 * Входящата кутия на една пощенска кутия, само това, което чете ReplyReader. Истинската е WebklexInbox (IMAP), в тестовете е фалшива.
 * Нищо не се изтрива и не се мести; единственото записване е флагът „прочетено“ върху писмо, което е познато на системата.
 */
interface Inbox
{
    /**
     * Непрочетените писма с UID над $afterUid, най-старото първо, най-много $limit. Само заглавки, без текст.
     *
     * @return list<array{uid: int, from: string, subject: string, message_id: ?string, in_reply_to: ?string, auto_submitted: ?string, failed_recipients: ?string}>
     */
    public function unseen(int $afterUid, int $limit): array;

    /** Първите $maxChars знака от текстовата част на писмото (без да го маркира като прочетено). */
    public function body(int $uid, int $maxChars): string;

    public function markSeen(int $uid): void;

    public function close(): void;
}
