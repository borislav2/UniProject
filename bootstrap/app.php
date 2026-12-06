<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\CaptureLeadAttribution;
use App\Http\Middleware\PublishBlogToFacebook;
use App\Http\Middleware\PublishBlogToLinkedIn;
use App\Http\Middleware\CheckAdminAccess;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\SetLocale;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
            'admin' => CheckAdminAccess::class,
            'role' => RequireRole::class,
        ]);
        $middleware->web(append: [\App\Http\Middleware\DesignPreview::class, CaptureLeadAttribution::class, PublishBlogToFacebook::class, PublishBlogToLinkedIn::class, \App\Http\Middleware\MonitorClientSites::class, \App\Http\Middleware\RunOutreachAutopilot::class, \App\Http\Middleware\CollectOpportunities::class, \App\Http\Middleware\RunSeoHealth::class, \App\Http\Middleware\SubmitToIndexNow::class, \App\Http\Middleware\SendSiteCheckFollowUps::class, \App\Http\Middleware\RemindUnansweredLeads::class, \App\Http\Middleware\ReadOutreachReplies::class]);
        // One-click unsubscribe (RFC 8058) is a POST from the mail provider, without a session or CSRF token.
        $middleware->validateCsrfTokens(except: ['otpisvane/*']);
        $middleware->prepend(\App\Http\Middleware\RedirectToCleanPath::class);
        $middleware->prepend(\App\Http\Middleware\RedirectToCanonicalHost::class);
        $middleware->append(SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
