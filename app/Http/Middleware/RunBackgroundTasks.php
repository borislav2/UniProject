<?php

namespace App\Http\Middleware;

use App\Support\BackgroundTask;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RunBackgroundTasks
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('creatium.scheduler')) {
            foreach (BackgroundTask::all() as $task) {
                if ($work = $task->claim($request->isMethod('GET'))) {
                    defer(fn () => rescue($work));
                }
            }
        }

        return $response;
    }
}
