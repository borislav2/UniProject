<?php

namespace App\Support\SiteCheck;

use Throwable;

/**
 * Само наблюдение отвън, на неща, които сървърът и DNS показват на всеки: кога изтича SSL сертификатът
 * и дали домейнът има SPF и DMARC за имейла. Нищо не се пробва, не се влиза и не се подават данни.
 * Всяка стъпка връща null, когато не може да се прочете (тогава проверката мълчи, не обвинява).
 */
class SecurityProbe
{
    public function enabled(): bool
    {
        return (bool) config('creatium.site_check.security_probe', true);
    }

    /** Дни до изтичане на сертификата (отрицателно = изтекъл), null когато не може да се прочете. */
    public function sslDaysLeft(string $host): ?int
    {
        $ip = app(HostResolver::class)->publicIp($host);
        if (! $ip) {
            return null;
        }
        try {
            $context = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false, 'peer_name' => $host, 'SNI_enabled' => true]]);
            $socket = @stream_socket_client("ssl://{$ip}:443", $errno, $error, 6, STREAM_CLIENT_CONNECT, $context);
            if (! $socket) {
                return null;
            }
            $cert = stream_context_get_params($socket)['options']['ssl']['peer_certificate'] ?? null;
            fclose($socket);
            $info = $cert ? openssl_x509_parse($cert) : null;

            return isset($info['validTo_time_t']) ? (int) floor(($info['validTo_time_t'] - time()) / 86400) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{mail: bool, spf: bool, dmarc: bool}|null  mail = домейнът има MX (иначе SPF и DMARC не са нужни)
     */
    public function emailAuth(string $domain): ?array
    {
        try {
            $mx = @dns_get_record($domain, DNS_MX);
            if ($mx === false) {
                return null;
            }
            if (! $mx) {
                return ['mail' => false, 'spf' => false, 'dmarc' => false];
            }
            $txt = fn (string $name): array => array_map(fn ($r) => (string) ($r['txt'] ?? ''), @dns_get_record($name, DNS_TXT) ?: []);

            return [
                'mail' => true,
                'spf' => (bool) array_filter($txt($domain), fn ($t) => stripos($t, 'v=spf1') === 0),
                'dmarc' => (bool) array_filter($txt('_dmarc.' . $domain), fn ($t) => stripos($t, 'v=DMARC1') === 0),
            ];
        } catch (Throwable) {
            return null;
        }
    }
}
