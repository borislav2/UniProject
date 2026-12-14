<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('creatium.scheduler')) {
    foreach (\App\Support\BackgroundTask::all() as $task) {
        $event = \Illuminate\Support\Facades\Schedule::call(function () use ($task) {
            if ($work = $task->claim()) {
                $work();
            }
        })->name('creatium:'.$task->name)->everyMinute()->withoutOverlapping(60);

        if ($task->name === 'outreach-send-queue' && config('creatium.outreach.send_queue.auto')) {
            $event->everyThirtySeconds();
        }
    }
}
