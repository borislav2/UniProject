<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Admin\FirstClients;
use Illuminate\Http\Request;

/**
 * Формата за целта „Първите клиенти“ (от „Днес“). Като „Автопилот“, я редактира всеки от екипа с достъп до админа:
 * тримата са собственици и цифрите са общи.
 */
class FirstClientsController extends Controller
{
    public function edit()
    {
        return view('admin.today.goal', [
            'settings' => FirstClients::settings(),
            'team' => User::orderBy('name')->get(['id', 'name']),
            'actions' => FirstClients::ACTIONS,
        ]);
    }

    public function update(Request $request)
    {
        $team = User::pluck('id')->all();
        $rules = [
            'subscriptions' => 'required|integer|min:0|max:1000',
            'target_date' => [\Illuminate\Validation\Rule::requiredIf((int) $request->input('subscriptions') > 0), 'nullable', 'date'],
            'start_date' => 'nullable|date',
            'weekly' => 'nullable|array',
        ];
        foreach ($team as $id) {
            foreach (array_keys(FirstClients::ACTIONS) as $key) {
                $rules["weekly.$id.$key"] = 'nullable|integer|min:0|max:1000';
            }
        }
        $data = $request->validate($rules, [
            'subscriptions.required' => 'Въведете броя абонаменти (0 изключва целта).',
            'target_date.required' => 'Изберете крайна дата.',
        ]);

        $weekly = [];
        foreach ($team as $id) {
            foreach (array_keys(FirstClients::ACTIONS) as $key) {
                $weekly[$id][$key] = (int) ($data['weekly'][$id][$key] ?? 0);
            }
        }
        $previous = FirstClients::settings();
        FirstClients::save([
            'subscriptions' => (int) $data['subscriptions'],
            'target_date' => $data['target_date'] ?? null,
            'start_date' => $data['start_date'] ?? $previous['start_date'] ?? now('Europe/Sofia')->toDateString(),
            'weekly' => $weekly,
        ]);

        return redirect()->route('admin.today')->with('success', 'Целта е запазена.');
    }
}
