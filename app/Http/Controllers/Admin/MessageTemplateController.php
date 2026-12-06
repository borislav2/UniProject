<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutreachCall;
use App\Models\Project;
use App\Models\ProjectNote;
use App\Support\Outreach\MessageTemplates;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * „Съобщения“: шаблоните за кратки съобщения във Viber, WhatsApp и SMS (Support\Outreach\MessageTemplates).
 * Приложението само се отваря с текста; тук се редактират шаблоните, връща се панелът с бутоните за ред от списъка
 * и се записва бележка, че съобщението е отворено (изпращането остава ръчно).
 */
class MessageTemplateController extends Controller
{
    private const CHANNELS = ['viber' => 'Viber', 'whatsapp' => 'WhatsApp', 'sms' => 'SMS'];

    public function index()
    {
        return view('admin.outreach.messages', [
            'texts' => ['bg' => MessageTemplates::all('bg'), 'en' => MessageTemplates::all('en')],
            'languages' => ['bg' => 'Български (български пазар)', 'en' => 'English (Великобритания, Ирландия, Нидерландия)'],
        ]);
    }

    public function update(Request $request)
    {
        $input = (array) $request->input('texts', []);
        $reset = (string) $request->input('reset');
        $isReset = preg_match('/^(bg|en)\.([a-z_]+)$/', $reset, $m) && MessageTemplates::default($m[1], $m[2]) !== null;
        if ($isReset) {
            $input[$m[1]][$m[2]] = MessageTemplates::default($m[1], $m[2]);
        }

        $errors = [];
        foreach (['bg', 'en'] as $lang) {
            foreach (array_keys(MessageTemplates::all($lang)) as $key) {
                $text = trim((string) ($input[$lang][$key] ?? ''));
                $label = MessageTemplates::KEYS[$key][0] . ' (' . strtoupper($lang) . ')';
                if ($text === '') {
                    $errors["texts.$lang.$key"] = "{$label}: напишете текст или върнете стандартния.";
                } elseif (mb_strlen($text) > 500) {
                    $errors["texts.$lang.$key"] = "{$label}: най-много 500 знака.";
                } elseif ($problems = MessageTemplates::violations($text)) {
                    $errors["texts.$lang.$key"] = "{$label}: " . implode(', ', $problems) . '.';
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        MessageTemplates::save($input);

        return redirect()->route('admin.messages.templates')->with('success', $isReset ? 'Върнат е текстът по подразбиране.' : 'Шаблоните са запазени.');
    }

    /** Панелът с бутоните за един ред от списъка: зарежда се при отваряне, за да не тежи списъкът. */
    public function panel(Request $request, string $type, int $id)
    {
        $messages = $type === 'call'
            ? MessageTemplates::forCall(OutreachCall::findOrFail($id), $request->user())
            : MessageTemplates::forProject(Project::findOrFail($id), $request->user());

        return view('admin.partials.message-panel', ['messages' => $messages]);
    }

    /** Бележка „Изпратено съобщение по Viber“ при клик на бутон: в историята на запитването или в бележката на обаждането. */
    public function log(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:call,project',
            'id' => 'required|integer',
            'template' => 'required|in:' . implode(',', array_keys(MessageTemplates::KEYS)),
            'channel' => 'required|in:' . implode(',', array_keys(self::CHANNELS)),
        ]);
        $line = 'Изпратено съобщение по ' . self::CHANNELS[$data['channel']] . ' (' . MessageTemplates::KEYS[$data['template']][0] . ')';

        if ($data['type'] === 'project') {
            $project = Project::findOrFail($data['id']);
            ProjectNote::create(['project_id' => $project->id, 'user_id' => $request->user()->id, 'kind' => 'note', 'body' => $line . '.']);
        } else {
            $call = OutreachCall::findOrFail($data['id']);
            $stamp = $line . ', ' . MessageTemplates::senderName($request->user()) . ', ' . now('Europe/Sofia')->format('d.m H:i');
            $call->forceFill(['note' => mb_substr(trim($call->note . "\n" . $stamp), -1000)])->save();
        }

        return response()->noContent();
    }
}
