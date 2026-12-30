<?php

namespace App\Http\Controllers;

use App\Models\OutreachSuppression;
use App\Models\Project;
use Illuminate\Http\Request;

/**
 * Отписване от писмата след безплатната проверка на сайт (линкът в писмото и бутонът „Отписване“ на Gmail и Outlook, RFC 8058).
 * GET само показва бутон: защитни програми в пощата отварят линковете сами. Подписан адрес, без вход и без CSRF (път otpisvane/). Спира писмата и записва адреса, за да не му пишем и по друг повод.
 */
class SiteCheckUnsubscribeController extends Controller
{
    public function __invoke(Request $request, Project $project)
    {
        abort_unless($project->leadKind() === 'site-check', 404);

        $suppressed = filled($project->client_email) && OutreachSuppression::where('email', mb_strtolower($project->client_email))->exists();
        if (! $request->isMethod('post')) {
            return response()->view('site-check-unsubscribed', ['project' => $project, 'done' => $suppressed]);
        }

        if (! $project->followup_stopped_at) {
            $project->forceFill(['followup_stopped_at' => now()])->save();
            $project->notes()->create(['user_id' => null, 'kind' => 'note', 'body' => 'Клиентът се отписа от писмата след проверката.']);
        }
        if (filled($project->client_email)) {
            OutreachSuppression::add($project->client_email, 'unsubscribed');
        }

        return $request->boolean('confirm')
            ? response()->view('site-check-unsubscribed', ['project' => $project, 'done' => true])
            : response()->noContent();
    }
}
