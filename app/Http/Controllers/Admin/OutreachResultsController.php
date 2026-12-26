<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutreachCall;
use App\Support\Admin\CallAnalytics;
use Illuminate\Http\Request;

/** „Потенциални клиенти“ → „Резултати“: какво става с обажданията (уникални бизнеси, опити, интерес, демо, срещи, спечелени, възражения). */
class OutreachResultsController extends Controller
{
    public function index(Request $request)
    {
        $filters = CallAnalytics::filters($request->query());
        // Бързи периоди: ?days=7|30|90 попълва началото (края е днес).
        if (in_array($request->query('days'), ['7', '30', '90'], true)) {
            $filters['from'] = now('Europe/Sofia')->subDays((int) $request->query('days'))->toDateString();
            $filters['to'] = null;
        }

        return view('admin.outreach.results', [
            'report' => CallAnalytics::report($filters),
            'filters' => $filters,
            'industries' => OutreachCall::whereNotNull('industry')->distinct()->orderBy('industry')->pluck('industry'),
            'cities' => OutreachCall::whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
        ]);
    }
}
