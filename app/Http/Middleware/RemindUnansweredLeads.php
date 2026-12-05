<?php

namespace App\Http\Middleware;

use App\Support\Admin\LeadReminders;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Без cron: посещенията пускат (след отговора, GET, най-много веднъж на 10 минути) второто напомняне за запитване,
 * което никой не е отворил 30 минути в работно време (App\Support\Admin\LeadReminders). Грешка никога не чупи страница.
 */
class RemindUnansweredLeads
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && LeadReminders::enabled() && LeadReminders::inWindow() && Cache::add('lead-reminders:tick', true, 600)) {
            defer(function () {
                try {
                    app(LeadReminders::class)->run();
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }

        return $response;
    }
}
