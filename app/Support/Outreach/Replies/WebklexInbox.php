<?php

namespace App\Support\Outreach\Replies;

use Illuminate\Support\Carbon;
use Webklex\PHPIMAP\Client;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message;

/**
 * IMAP четене на INBOX. Всичко се взима с „peek“ (без да се маркира прочетено), заглавките отделно от текста,
 * а текстът само за писмата, които ReplyReader разпознае. Не е покрит от тестове с жива поща: тестовете ползват фалшива Inbox.
 */
class WebklexInbox implements Inbox
{
    private ?Client $client = null;

    private ?Folder $folder = null;

    /** @var array<int, Message> */
    private array $messages = [];

    /** @param array{host: string, port: int, encryption: string, username: ?string, password: ?string} $imap */
    public function __construct(private array $imap) {}

    private function folder(): Folder
    {
        if ($this->folder) {
            return $this->folder;
        }
        $encryption = in_array($this->imap['encryption'], ['ssl', 'tls', 'starttls'], true) ? $this->imap['encryption'] : false;
        $this->client = (new ClientManager)->make([
            'host' => $this->imap['host'],
            'port' => (int) $this->imap['port'],
            'encryption' => $encryption,
            'validate_cert' => true,
            'username' => (string) $this->imap['username'],
            'password' => (string) $this->imap['password'],
            'protocol' => 'imap',
            'timeout' => 20,
        ]);
        $this->client->connect();

        return $this->folder = $this->client->getFolder('INBOX') ?? throw new \RuntimeException('Папката INBOX не е намерена.');
    }

    public function unseen(int $afterUid, int $limit): array
    {
        $since = Carbon::now()->subDays(max(1, (int) config('creatium.outreach.replies.lookback_days')));
        $found = $this->folder()->query()->whereUnseen()->whereSince($since)->leaveUnread()->setFetchBody(false)->setFetchFlags(false)->get();

        $rows = [];
        foreach ($found as $message) {
            $uid = (int) $message->getUid();
            if ($uid <= $afterUid) {
                continue;
            }
            $this->messages[$uid] = $message;
            $rows[$uid] = [
                'uid' => $uid,
                'from' => strtolower((string) ($message->getFrom()->first()->mail ?? '')),
                'subject' => mb_substr(trim((string) $message->getSubject()), 0, 250),
                'message_id' => $this->text($message, 'message_id'),
                'in_reply_to' => $this->text($message, 'in_reply_to'),
                'auto_submitted' => $this->text($message, 'auto_submitted') ?? $this->text($message, 'x_autoreply') ?? $this->text($message, 'x_autorespond'),
                'failed_recipients' => $this->text($message, 'x_failed_recipients'),
            ];
        }
        ksort($rows);

        return array_slice(array_values($rows), 0, $limit);
    }

    private function text(Message $message, string $name): ?string
    {
        try {
            $value = trim((string) $message->getHeader()?->get($name));

            return $value === '' ? null : mb_substr($value, 0, 500);
        } catch (\Throwable) {
            return null;
        }
    }

    public function body(int $uid, int $maxChars): string
    {
        $message = $this->folder()->query()->whereUid($uid)->leaveUnread()->setFetchBody(true)->get()->first();
        if (! $message) {
            return '';
        }
        $text = trim((string) $message->getTextBody());
        if ($text === '') {
            $text = html_entity_decode(strip_tags(preg_replace('/<(style|script)\b.*?<\/\1>/is', '', (string) $message->getHTMLBody())), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return mb_substr(mb_scrub($text), 0, $maxChars);
    }

    public function markSeen(int $uid): void
    {
        $message = $this->messages[$uid] ?? $this->folder()->query()->whereUid($uid)->leaveUnread()->setFetchBody(false)->get()->first();
        $message?->setFlag('Seen');
    }

    public function close(): void
    {
        try {
            $this->client?->disconnect();
        } catch (\Throwable) {
        }
        $this->client = $this->folder = null;
    }
}
