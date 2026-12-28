<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send all email
    | messages unless another mailer is explicitly specified when sending
    | the message. All additional mailers can be configured within the
    | "mailers" array. Examples of each type of mailer are provided.
    |
    */

    'default' => env('MAIL_MAILER', 'log'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers that can be used
    | when delivering an email. You may specify which one you're using for
    | your mailers below. You may also add additional mailers if needed.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses", "ses-v2",
    |            "postmark", "resend", "log", "array",
    |            "failover", "roundrobin"
    |
    */

    // Пощенските кутии за първи писма (OUTREACH_MAILBOXES=1,2,3 -> мейлъри outreach_1, outreach_2, ...). Метаданните са в creatium.outreach.mailboxes.
    // IMAP за четене на отговорите на писмата до потенциални клиенти (Support\Outreach\ReplyReader). Ключът е номерът на кутията; „0“ е старата единична поща
    // (OUTREACH_IMAP_HOST, _PORT, _ENCRYPTION, по желание _USERNAME и _PASSWORD, иначе ползва OUTREACH_MAIL_USERNAME и _PASSWORD). За OUTREACH_MAILBOXES:
    // OUTREACH_MAIL_N_IMAP_HOST, _IMAP_PORT (993), _IMAP_ENCRYPTION (ssl|tls|none) с входното име и паролата на SMTP (Zoho и Google Workspace ползват една и съща парола).
    // Кутия без host не се чете. Тук е единственото място, което чете тези променливи.
    'outreach_imap' => (static function () {
        $boxes = [];
        $legacyHost = env('OUTREACH_IMAP_HOST');
        if (filled($legacyHost)) {
            $boxes['0'] = [
                'host' => $legacyHost,
                'port' => (int) (env('OUTREACH_IMAP_PORT') ?: 993),
                'encryption' => strtolower((string) env('OUTREACH_IMAP_ENCRYPTION', 'ssl')),
                'username' => env('OUTREACH_IMAP_USERNAME') ?: env('OUTREACH_MAIL_USERNAME'),
                'password' => env('OUTREACH_IMAP_PASSWORD') ?: env('OUTREACH_MAIL_PASSWORD'),
            ];
        }
        $ids = array_filter(array_map('trim', explode(',', (string) env('OUTREACH_MAILBOXES', ''))), fn ($n) => preg_match('/^[1-9]\d{0,2}$/', $n) === 1);
        foreach (array_unique($ids) as $n) {
            if (! filled(env("OUTREACH_MAIL_{$n}_IMAP_HOST"))) {
                continue;
            }
            $boxes[(string) $n] = [
                'host' => env("OUTREACH_MAIL_{$n}_IMAP_HOST"),
                'port' => (int) (env("OUTREACH_MAIL_{$n}_IMAP_PORT") ?: 993),
                'encryption' => strtolower((string) env("OUTREACH_MAIL_{$n}_IMAP_ENCRYPTION", 'ssl')),
                'username' => env("OUTREACH_MAIL_{$n}_USERNAME"),
                'password' => env("OUTREACH_MAIL_{$n}_PASSWORD"),
            ];
        }

        return $boxes;
    })(),

    'mailers' => array_merge((static function () {
        $mailers = [];
        $ids = array_filter(array_map('trim', explode(',', (string) env('OUTREACH_MAILBOXES', ''))), fn ($n) => preg_match('/^[1-9]\d{0,2}$/', $n) === 1);
        foreach (array_unique($ids) as $n) {
            $port = (int) (env("OUTREACH_MAIL_{$n}_PORT") ?: 587);
            $encryption = strtolower((string) env("OUTREACH_MAIL_{$n}_ENCRYPTION", $port === 465 ? 'ssl' : 'tls'));
            $mailers["outreach_{$n}"] = [
                'transport' => 'smtp',
                'scheme' => in_array($encryption, ['ssl', 'smtps'], true) ? 'smtps' : 'smtp',
                'host' => env("OUTREACH_MAIL_{$n}_HOST"),
                'port' => $port,
                'username' => env("OUTREACH_MAIL_{$n}_USERNAME"),
                'password' => env("OUTREACH_MAIL_{$n}_PASSWORD"),
                'timeout' => 20,
            ];
        }

        return $mailers;
    })(), [

        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME'),
            'url' => env('MAIL_URL'),
            'host' => env('MAIL_HOST', '127.0.0.1'),
            'port' => env('MAIL_PORT', 2525),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            // Формите пращат, докато посетителят чака: без лимит PHP чака 60 секунди.
            'timeout' => 15,
            'local_domain' => env('MAIL_EHLO_DOMAIN', parse_url((string) env('APP_URL', 'http://localhost'), PHP_URL_HOST)),
        ],

        // Отделна поща за първи писма до нови бизнеси (Потенциални клиенти), на отделен домейн,
        // за да не рискуваме репутацията на основния. Настройва се с deploy/configure-outreach-mail.sh.
        'outreach' => [
            'transport' => 'smtp',
            'scheme' => env('OUTREACH_MAIL_SCHEME'),
            'host' => env('OUTREACH_MAIL_HOST'),
            'port' => env('OUTREACH_MAIL_PORT', 587),
            'username' => env('OUTREACH_MAIL_USERNAME'),
            'password' => env('OUTREACH_MAIL_PASSWORD'),
            'timeout' => 20,
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'postmark' => [
            'transport' => 'postmark',
            // 'message_stream_id' => env('POSTMARK_MESSAGE_STREAM_ID'),
            // 'client' => [
            //     'timeout' => 5,
            // ],
        ],

        'resend' => [
            'transport' => 'resend',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
            'retry_after' => 60,
        ],

        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => [
                'ses',
                'postmark',
            ],
            'retry_after' => 60,
        ],

    ]),

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all emails sent by your application to be sent from
    | the same address. Here you may specify a name and address that is
    | used globally for all emails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

];
