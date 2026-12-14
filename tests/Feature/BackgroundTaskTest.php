<?php

namespace Tests\Feature;

use App\Http\Middleware\RunBackgroundTasks;
use App\Support\BackgroundTask;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BackgroundTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduler_replaces_visit_triggers_and_keeps_locks(): void
    {
        $schedule = app(Schedule::class);
        $this->assertFalse(config('creatium.scheduler'));
        $this->assertEmpty($schedule->events());

        config(['creatium.scheduler' => true, 'creatium.outreach.send_queue.auto' => true]);
        require base_path('routes/console.php');

        $events = collect($schedule->events())->keyBy('description');
        $this->assertCount(14, $events);
        foreach (BackgroundTask::all() as $task) {
            $this->assertTrue($events['creatium:'.$task->name]->withoutOverlapping);
        }
        $this->assertSame(30, $events['creatium:outreach-send-queue']->repeatSeconds);

        (new RunBackgroundTasks)->handle(Request::create('/'), fn () => response('ok'));
        $this->assertFalse(Cache::has('site-monitor:tick'));
        $this->assertFalse(Cache::has('outreach-send-queue:poke'));

        $events['creatium:site-monitor']->run(app());
        $this->assertTrue(Cache::has('site-monitor:tick'));
    }

    public function test_queue_claim_is_shared_and_expires_after_thirty_seconds(): void
    {
        $queue = collect(BackgroundTask::all())->firstWhere('name', 'outreach-send-queue');
        config(['creatium.outreach.send_queue.auto' => false]);
        $this->assertNull($queue->claim());
        config(['creatium.outreach.send_queue.auto' => true]);
        $this->assertNotNull($queue->claim(false));
        $this->assertNull($queue->claim());
        $this->travel(31)->seconds();
        $this->assertNotNull($queue->claim());
    }
}
