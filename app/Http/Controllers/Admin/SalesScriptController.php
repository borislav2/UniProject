<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Admin\LeadDuty;
use App\Support\Admin\SalesScripts;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * „Сценарии“: какво казваме по телефона, отговорите на възраженията (те са и причините за загуба) и дежурният за новите запитвания.
 * Показват се в сгъваем панел до „Следващо обаждане“ и в картата на запитването.
 */
class SalesScriptController extends Controller
{
    public function index()
    {
        $members = LeadDuty::members();

        return view('admin.outreach.scripts', [
            'scripts' => SalesScripts::all(),
            'noSiteScripts' => SalesScripts::noSite(),
            'say' => SalesScripts::SAY,
            'duty' => LeadDuty::settings(),
            'team' => User::orderBy('name')->get(['id', 'name', 'profile']),
            'members' => $members,
        ]);
    }

    public function update(Request $request)
    {
        $input = $request->validate([
            'say' => 'required|array',
            'say.*' => 'nullable|string|max:1500',
            'objections' => 'nullable|array|max:20',
            'objections.*.label' => 'nullable|string|max:80',
            'objections.*.answer' => 'nullable|string|max:1500',
            'no_site' => 'nullable|array',
            'no_site.say' => 'nullable|array',
            'no_site.say.*' => 'nullable|string|max:1500',
            'no_site.objections' => 'nullable|array|max:20',
            'no_site.objections.*.label' => 'nullable|string|max:80',
            'no_site.objections.*.answer' => 'nullable|string|max:1500',
        ]);

        $errors = [];
        foreach ($input['say'] as $key => $text) {
            if (isset(SalesScripts::SAY[$key]) && ($problems = SalesScripts::violations((string) $text))) {
                $errors["say.$key"] = SalesScripts::SAY[$key] . ': ' . implode(', ', $problems) . '.';
            }
        }
        foreach ($input['objections'] ?? [] as $i => $row) {
            foreach (['label' => 'Възражение', 'answer' => 'Отговор'] as $field => $name) {
                if ($problems = SalesScripts::violations((string) ($row[$field] ?? ''))) {
                    $errors["objections.$i.$field"] = $name . ' (ред ' . ($i + 1) . '): ' . implode(', ', $problems) . '.';
                }
            }
            if (filled($row['label'] ?? null) xor filled($row['answer'] ?? null)) {
                $errors["objections.$i.answer"] = 'Ред ' . ($i + 1) . ': попълнете и възражението, и отговора (или изчистете реда).';
            }
        }
        foreach ($input['no_site']['say'] ?? [] as $key => $text) {
            if (isset(SalesScripts::SAY[$key]) && ($problems = SalesScripts::violations((string) $text))) {
                $errors["no_site.say.$key"] = 'Бизнес без сайт, ' . mb_strtolower(SalesScripts::SAY[$key]) . ': ' . implode(', ', $problems) . '.';
            }
        }
        foreach ($input['no_site']['objections'] ?? [] as $i => $row) {
            foreach (['label' => 'Възражение', 'answer' => 'Отговор'] as $field => $name) {
                if ($problems = SalesScripts::violations((string) ($row[$field] ?? ''))) {
                    $errors["no_site.objections.$i.$field"] = 'Бизнес без сайт, ' . mb_strtolower($name) . ' (ред ' . ($i + 1) . '): ' . implode(', ', $problems) . '.';
                }
            }
            if (filled($row['label'] ?? null) xor filled($row['answer'] ?? null)) {
                $errors["no_site.objections.$i.answer"] = 'Бизнес без сайт, ред ' . ($i + 1) . ': попълнете и възражението, и отговора (или изчистете реда).';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        SalesScripts::save($input);

        return redirect()->route('admin.scripts')->with('success', 'Сценариите са запазени.');
    }

    public function duty(Request $request)
    {
        $data = $request->validate([
            'mode' => 'required|in:' . implode(',', array_keys(LeadDuty::MODES)),
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
        ]);
        LeadDuty::save($data['mode'], $data['user_ids'] ?? []);

        return redirect()->route('admin.scripts')->with('success', 'Дежурството е запазено.');
    }
}
