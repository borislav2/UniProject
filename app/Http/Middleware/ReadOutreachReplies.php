<?php

namespace App\Http\Middleware;

use App\Support\Outreach\ReplyReader;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Без cron: посещенията (GET, след отговора, най-много веднъж на 10 минути) четат отговорите на писмата до потенциални клиенти
 * (Support\Outreach\ReplyReader). Включено само в production (OUTREACH_REPLIES) и само докато има IMAP настройки. Грешка никога не чупи страница.
 */
class ReadOutreachReplies
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && ReplyReader::enabled() && Cache::add(ReplyReader::LOCK_KEY, true, (int) config('creatium.outreach.replies.interval_minutes') * 60)) {
            defer(function () {
                try {
                    app(ReplyReader::class)->run();
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        }

        return $response;
    }
}
