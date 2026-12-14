<?php

namespace App\Support;

use App\Support\Admin\LeadReminders;
use App\Support\Admin\SiteMonitor;
use App\Support\Facebook\FacebookPublisher;
use App\Support\LinkedIn\LinkedInPublisher;
use App\Support\Opportunities\Collector;
use App\Support\Outreach\Autopilot;
use App\Support\Outreach\FullAutopilot;
use App\Support\Outreach\ReplyReader;
use App\Support\Outreach\Sender;
use App\Support\Seo\IndexNow;
use App\Support\Seo\SiteHealth;
use App\Support\SiteCheck\FollowUps;
use App\Support\SiteCheck\MonthlyChecks;
use Closure;
use Illuminate\Support\Facades\Cache;

final class BackgroundTask
{
    private function __construct(
        public readonly string $name,
        private readonly Closure $claim,
        private readonly Closure $work,
        private readonly bool $getOnly = true,
    ) {}

    // Claim the same cache slot in both modes, including during a deployment.
    public function claim(bool $isGet = true): ?Closure
    {
        return ($isGet || ! $this->getOnly) && ($this->claim)() ? $this->work : null;
    }

    /** @return list<self> */
    public static function all(): array
    {
        return [
            new self('outreach-replies',
                fn () => ReplyReader::enabled() && Cache::add(ReplyReader::LOCK_KEY, true, (int) config('creatium.outreach.replies.interval_minutes') * 60),
                fn () => app(ReplyReader::class)->run(),
            ),
            new self('lead-reminders',
                fn () => LeadReminders::enabled() && LeadReminders::inWindow() && Cache::add('lead-reminders:tick', true, 600),
                fn () => app(LeadReminders::class)->run(),
            ),
            new self('site-check-followups',
                fn () => FollowUps::enabled() && FollowUps::inWindow() && Cache::add('site-check-followups:tick', true, 600),
                fn () => app(FollowUps::class)->run(),
            ),
            new self('monthly-checks',
                fn () => MonthlyChecks::enabled() && Cache::add('monthly-checks:tick', true, 600),
                fn () => app(MonthlyChecks::class)->run(1),
            ),
            new self('indexnow',
                fn () => IndexNow::enabled() && Cache::add('indexnow:tick', true, 600),
                fn () => IndexNow::submitNewPosts(),
            ),
            new self('seo-health',
                fn () => SiteHealth::enabled() && Cache::add('seo-health:poke', true, 600),
                fn () => SiteHealth::tick(),
            ),
            new self('opportunities',
                fn () => Collector::enabled() && Cache::add('opportunities:poke', true, 300),
                fn () => app(Collector::class)->tick(),
            ),
            new self('outreach-autopilot',
                fn () => Autopilot::enabled() && Autopilot::inHours() && Cache::add('outreach-autopilot:poke', true, 60),
                fn () => app(Autopilot::class)->tick(),
                getOnly: false,
            ),
            new self('outreach-send-queue',
                fn () => config('creatium.outreach.send_queue.auto') && Cache::add('outreach-send-queue:poke', true, 30),
                fn () => Sender::flushQueued(),
                getOnly: false,
            ),
            new self('outreach-autosend',
                fn () => FullAutopilot::active() && FullAutopilot::windowOpen() && Cache::add('outreach-autosend:poke', true, 60),
                fn () => FullAutopilot::tick(),
                getOnly: false,
            ),
            new self('outreach-autosend-digest',
                fn () => FullAutopilot::switchedOn() && Cache::add('outreach-autosend-digest:poke', true, 120) && FullAutopilot::digestDue(),
                fn () => FullAutopilot::sendDigest(),
                getOnly: false,
            ),
            new self('site-monitor',
                fn () => Cache::add('site-monitor:tick', true, 900) && SiteMonitor::watched()->exists(),
                fn () => app(SiteMonitor::class)->run(),
                getOnly: false,
            ),
            new self('linkedin',
                fn () => LinkedInPublisher::ready() && ! LinkedInPublisher::paused() && Cache::add('linkedin:tick', true, 600),
                fn () => app(LinkedInPublisher::class)->run(),
                getOnly: false,
            ),
            new self('facebook',
                fn () => FacebookPublisher::configured() && ! FacebookPublisher::paused() && Cache::add('facebook:tick', true, 600),
                fn () => app(FacebookPublisher::class)->run(),
                getOnly: false,
            ),
        ];
    }
}
