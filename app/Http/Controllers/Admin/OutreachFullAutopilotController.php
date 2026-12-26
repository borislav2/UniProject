<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Outreach\FullAutopilot;
use Illuminate\Http\Request;

/** „Пълен автопилот“ на екрана „Автопилот“: настройки, „Спри всичко“ и „Включи отново“. Работи само с OUTREACH_AUTOSEND=true в .env. */
class OutreachFullAutopilotController extends Controller
{
    public function settings(Request $request)
    {
        $validated = $request->validate(['min_score' => 'required|integer|min:0|max:100']);

        // Без аварийния ключ настройката „включен“ не може да се сложи (стойността остава изключена).
        FullAutopilot::saveSettings([
            'enabled' => FullAutopilot::switchedOn() && $request->boolean('enabled'),
            'claude_letters' => $request->boolean('claude_letters'),
            'min_score' => (int) $validated['min_score'],
            'allow_risky' => $request->boolean('allow_risky'),
            'allow_partners' => $request->boolean('allow_partners'),
            'weekends' => $request->boolean('weekends'),
            // Платено и праща писма: само с аварийния ключ и ANTHROPIC_API_KEY.
            'kreo_replies' => FullAutopilot::switchedOn() && \App\Support\Reviews\ReviewReplyWriter::usesClaude() && $request->boolean('kreo_replies'),
        ]);

        return redirect()->route('admin.outreach.autopilot')->with('success', 'Настройките на пълния автопилот са запазени.');
    }

    public function stop(Request $request)
    {
        FullAutopilot::stop('Спрян ръчно от ' . $request->user()->name . '.', manual: true);

        return redirect()->route('admin.outreach.autopilot')->with('success', 'Пълният автопилот е спрян. Чакащите автоматични писма са върнати в „За одобрение“.');
    }

    public function resume()
    {
        FullAutopilot::resume();

        return redirect()->route('admin.outreach.autopilot')->with('success', 'Спирането е вдигнато. Включете „Пълен автопилот“ от настройките, ако е изключен. От сега се броят само нови събития за автоматичното спиране.');
    }
}
