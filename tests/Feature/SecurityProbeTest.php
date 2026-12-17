<?php

namespace Tests\Feature;

use App\Support\SiteCheck\HostResolver;
use App\Support\SiteCheck\IssueCatalog;
use App\Support\SiteCheck\SecurityProbe;
use App\Support\SiteCheck\SiteCrawler;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SecurityProbeTest extends TestCase
{
    private function crawl(?int $days, ?array $mail): array
    {
        config(['creatium.site_check.security_probe' => true]);
        $this->app->instance(HostResolver::class, new class extends HostResolver
        {
            public function publicIp(string $host): ?string
            {
                return '93.184.216.34';
            }
        });
        $this->app->instance(SecurityProbe::class, new class($days, $mail) extends SecurityProbe
        {
            public function __construct(private ?int $days, private ?array $mail) {}

            public function sslDaysLeft(string $host): ?int
            {
                return $this->days;
            }

            public function emailAuth(string $domain): ?array
            {
                return $this->mail;
            }
        });
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(fn () => Http::response('<!doctype html><html lang="bg"><head><title>Фирма</title></head><body>Здравейте</body></html>', 200, ['Content-Type' => 'text/html']));
        $result = app(SiteCrawler::class)->crawl('https://firma.bg/', 5, 30);

        return collect($result['issues'])->keyBy('key')->all();
    }

    public function test_expired_and_expiring_certificates_are_reported(): void
    {
        $this->assertArrayHasKey('ssl_expired', $this->crawl(-3, null));
        $this->assertSame('3', $this->crawl(-3, null)['ssl_expired']['examples'][0]['note']);
        $this->assertSame('error', IssueCatalog::severity('ssl_expired'));

        $soon = $this->crawl(6, null);
        $this->assertArrayHasKey('ssl_expiring', $soon);
        $this->assertArrayNotHasKey('ssl_expired', $soon);
    }

    public function test_a_healthy_or_unreadable_certificate_says_nothing(): void
    {
        foreach ([90, null] as $days) {
            $by = $this->crawl($days, null);
            $this->assertArrayNotHasKey('ssl_expired', $by);
            $this->assertArrayNotHasKey('ssl_expiring', $by);
        }
    }

    public function test_missing_spf_and_dmarc_only_matter_when_the_domain_has_mail(): void
    {
        $by = $this->crawl(90, ['mail' => true, 'spf' => false, 'dmarc' => false]);
        $this->assertArrayHasKey('no_spf', $by);
        $this->assertArrayHasKey('no_dmarc', $by);

        $by = $this->crawl(90, ['mail' => true, 'spf' => true, 'dmarc' => false]);
        $this->assertArrayNotHasKey('no_spf', $by);
        $this->assertArrayHasKey('no_dmarc', $by);

        $by = $this->crawl(90, ['mail' => false, 'spf' => false, 'dmarc' => false]);
        $this->assertArrayNotHasKey('no_spf', $by);
        $this->assertArrayNotHasKey('no_dmarc', $by);

        $by = $this->crawl(90, null);
        $this->assertArrayNotHasKey('no_spf', $by);
    }

    public function test_the_probe_is_off_by_default_in_tests(): void
    {
        $this->assertFalse((new SecurityProbe)->enabled());
    }
}
