<?php

namespace App\Http\Middleware;

use App\Support\Outreach\Autopilot;
use App\Support\Outreach\Sender;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * На сървъра няма cron, затова посещенията задвижват автопилота: най-много веднъж на минута (и само при включен автопилот
 * в работно време) след отговора се вика Autopilot::tick(), който сам пази паузата от 10 минути. Автопилотът никога не праща писма.
 * Втората малка стъпка праща вече одобрените писма от опашката (Sender::flushQueued), най-много веднъж на 30 секунди.
 */
class RunOutreachAutopilot
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (Autopilot::enabled() && Autopilot::inHours() && Cache::add('outreach-autopilot:poke', true, 60)) {
            defer(fn () => app(Autopilot::class)->tick());
        }

        // Одобрените писма на опашка (пауза между писмата от кутия) излизат и при изключен автопилот: човек вече ги е одобрил.
        // Само при посещение, най-много на 30 секунди, а Sender::flushQueued() сам пази работното време и всички правила.
        if (config('creatium.outreach.send_queue.auto') && Cache::add('outreach-send-queue:poke', true, 30)) {
            defer(fn () => Sender::flushQueued());
        }

        return $response;
    }
}
