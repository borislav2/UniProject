<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutreachProspect;
use App\Support\Outreach\Cadence;
use Illuminate\Http\Request;

/** Каденцията (ADMIN-PLAN 1.5): отбелязване на стъпка като направена или пропусната, обаждането от задачата и дните от „Автопилот“. */
class OutreachCadenceController extends Controller
{
    public function mark(Request $request, OutreachProspect $prospect, string $step)
    {
        $validated = $request->validate(['result' => 'required|in:done,skipped']);
        Cadence::mark($prospect, $step, $validated['result'], $request->user()->id);

        return back()->with('success', Cadence::STEPS[$step][0] . ' за ' . $prospect->displayName() . ($validated['result'] === 'done' ? ' е отбелязана като направена.' : ' е пропусната.'));
    }

    /** „Към обаждане“: запис в списъка за обаждане (един на бизнес) и направо към него. Статусът на бизнеса не се променя. */
    public function call(OutreachProspect $prospect)
    {
        $call = Cadence::callFor($prospect);

        return redirect()->route('admin.outreach.calls.next', ['call' => $call->id]);
    }

    public function settings(Request $request)
    {
        $request->validate([
            'cadence' => 'required|array',
            'cadence.*.day' => 'required|integer|min:1|max:60',
        ]);
        Cadence::saveSettings((array) $request->input('cadence'));

        return redirect()->route('admin.outreach.autopilot')->with('success', 'Дните на каденцията са запазени.');
    }
}
