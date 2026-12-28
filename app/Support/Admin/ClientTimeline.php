<?php

namespace App\Support\Admin;

use App\Models\ChatConversation;
use App\Models\ClientEmail;
use App\Models\ClientPayment;
use App\Models\OutreachProspect;
use App\Models\Project;
use App\Models\ProjectNote;
use App\Support\SiteCheck\Offers;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Една хронология на клиента: запитването, бележките, разговорите и етапите, имейлите, плащанията,
 * проверките на сайта, известията от наблюдението и избраната оферта след проверката.
 * Само чете записаното, нищо не променя. Най-новото е най-горе.
 */
class ClientTimeline
{
    /** Видовете за филтъра (ключ => име). */
    public const TYPES = [
        'lead' => 'Запитване',
        'note' => 'Бележки и разговори',
        'stage' => 'Етапи',
        'email' => 'Имейли',
        'payment' => 'Плащания',
        'check' => 'Проверки на сайта',
        'monitor' => 'Наблюдение',
    ];

    /** @return Collection<int, array{at: Carbon, type: string, kind: string, text: string, user: ?string, url: ?string}> */
    public static function for(Project $project): Collection
    {
        $items = collect([self::item($project->created_at, 'lead', 'Създаден', $project->source === 'website'
            ? 'Запитване от сайта' . ($project->lead_channel ? ' (' . $project->lead_channel . ')' : '')
            : 'Проектът е създаден' . ($project->source ? ' (' . $project->source . ')' : ''))]);

        $hasPayments = ClientPayment::where('project_id', $project->id)->exists();
        foreach ($project->notes()->with('user')->get() as $note) {
            // Плащането и поръчаната оферта вече са записи със собствен ред: не ги показваме два пъти.
            if ($note->kind === 'note' && (($hasPayments && str_starts_with($note->body, 'Платено за ')) || ($project->site_check_offer_at && str_starts_with($note->body, 'Клиентът поиска оферта „')))) {
                continue;
            }
            $items->push(self::item($note->created_at, $note->kind === 'stage' ? 'stage' : 'note', ProjectNote::KINDS[$note->kind] ?? $note->kind, $note->body, $note->user?->name));
        }

        $emails = ClientEmail::query()->where(function ($q) use ($project) {
            $q->where('project_id', $project->id);
            if ($project->client_email) {
                $q->orWhereRaw('lower(to_email) = ?', [mb_strtolower(trim($project->client_email))]);
            }
        })->get();
        foreach ($emails as $email) {
            $items->push(self::item($email->sent_at ?? $email->created_at, 'email', 'Имейл', ($email->error ? 'Неизпратен: ' : 'Изпратен: ') . $email->subject . ' → ' . $email->to_email));
        }

        foreach (ClientPayment::where('project_id', $project->id)->get() as $payment) {
            $month = Carbon::createFromFormat('!Y-m', $payment->period)->locale('bg')->isoFormat('MMMM YYYY');
            $items->push(self::item($payment->paid_on?->copy()->shiftTimezone('Europe/Sofia')->startOfDay() ?? $payment->created_at, 'payment', 'Плащане',
                "Платено за {$month}: " . number_format((float) $payment->amount, 2, ',', ' ') . ' €'));
        }

        $report = $project->site_check_report;
        if (is_array($report)) {
            $at = ! empty($report['checked_at']) ? Carbon::parse($report['checked_at']) : $project->monthly_check_at;
            if ($at) {
                $items->push(self::item($at, 'check', $project->monthly_check ? 'Месечна проверка' : 'Проверка на сайта',
                    isset($report['score']) ? 'Оценка ' . (int) $report['score'] . ' от 100' : 'Проверката не успя'));
            }
        }

        if ($project->site_check_offer_at) {
            $name = Offers::text((string) $project->site_check_offer)['name'] ?? $project->site_check_offer;
            $items->push(self::item($project->site_check_offer_at, 'lead', 'Оферта след проверката', 'Клиентът поиска „' . $name . '“'));
        }

        if ($project->monitor_alerted_at) {
            $problems = SiteMonitor::problems($project);
            $items->push(self::item($project->monitor_alerted_at, 'monitor', 'Наблюдение', $problems ? implode('; ', $problems) : 'Известие за проблем със сайта'));
        }

        foreach (ChatConversation::where('lead_id', $project->id)->get() as $chat) {
            $items->push(self::item($chat->created_at, 'lead', 'Крео', 'Разговор в чата на сайта', null, route('admin.chats.show', $chat)));
        }
        foreach (OutreachProspect::where('project_id', $project->id)->get() as $prospect) {
            if ($prospect->sent_at) {
                $items->push(self::item($prospect->sent_at, 'email', 'Писмо', 'Първо писмо до ' . $prospect->email));
            }
            if ($prospect->clicked_at) {
                $items->push(self::item($prospect->last_clicked_at ?? $prospect->clicked_at, 'email', 'Клик', 'Кликна: ' . (OutreachProspect::CLICK_LINKS[$prospect->last_click_link] ?? $prospect->last_click_link) . ($prospect->click_count > 1 ? " ({$prospect->click_count}×)" : '')));
            }
        }

        return $items->filter(fn ($item) => $item['at'])->sortByDesc(fn ($item) => $item['at']->getTimestamp())->values();
    }

    /** Колко записа има от всеки вид (за филтъра). */
    public static function counts(Collection $items): array
    {
        return $items->countBy('type')->all();
    }

    private static function item($at, string $type, string $kind, string $text, ?string $user = null, ?string $url = null): array
    {
        return ['at' => $at, 'type' => $type, 'kind' => $kind, 'text' => $text, 'user' => $user, 'url' => $url];
    }
}
