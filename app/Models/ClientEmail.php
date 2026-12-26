<?php

namespace App\Models;

use App\Support\ClientEmails;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ClientEmail extends Model
{
    protected $fillable = ['project_id', 'outreach_prospect_id', 'user_id', 'template', 'to_email', 'subject', 'attachment_name', 'data', 'sent_at', 'error', 'mailbox', 'auto'];

    protected $casts = [
        'data' => 'array',
        'sent_at' => 'datetime',
        'auto' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function outreachProspect(): BelongsTo
    {
        return $this->belongsTo(OutreachProspect::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function offer(): HasOne
    {
        return $this->hasOne(ClientOffer::class);
    }

    /**
     * Какво се случи след изпращането, най-важното първо: [текст, класове] (същият вид като ClientOffer::statusChips()).
     * Само истински действия на човека (отвори офертата или доклада, кликна, отговори). Отварянето на самото писмо не се следи:
     * няма скрит пиксел, а Gmail и Apple Mail и без това отварят картинките сами.
     */
    public function signals(): array
    {
        if (! $this->sent_at) {
            return [['Не е изпратен', 'bg-red-100 text-red-800']];
        }
        if ($this->offer) {
            return $this->offer->statusChips();
        }

        $at = fn ($time) => $time->copy()->timezone('Europe/Sofia')->format('d.m H:i');
        $chips = [];
        if ($prospect = $this->outreachProspect) {
            $after = fn ($time) => $time && $time->gte($this->sent_at);
            if ($after($prospect->replied_at)) {
                $chips[] = ['Отговори ' . $at($prospect->replied_at), 'bg-green-100 text-green-800'];
            }
            if ($after($prospect->report_opened_at)) {
                $chips[] = ['Отвори доклада ' . $at($prospect->report_opened_at), 'bg-blue-100 text-blue-800'];
            }
            if ($after($prospect->last_clicked_at)) {
                $chips[] = ['Кликна ' . $at($prospect->last_clicked_at), 'bg-blue-100 text-blue-800'];
            }
        }

        return $chips ?: [['Изпратен', 'bg-gray-100 text-gray-700']];
    }

    /** Обобщение за последните дни: изпратени, отворили оферта или доклад, кликнали, отговорили и грешки (броят е на писма). */
    public static function summary(int $days = 30): array
    {
        $emails = self::with(['offer', 'outreachProspect'])->where('created_at', '>=', now()->subDays($days))->get();
        $sent = $emails->whereNotNull('sent_at');
        $prospect = fn (string $field) => $sent->filter(fn ($e) => $e->outreachProspect?->{$field} && $e->outreachProspect->{$field}->gte($e->sent_at));

        return [
            'Изпратени' => $sent->count(),
            'Отворили оферта или доклад' => $sent->filter(fn ($e) => ($e->offer?->open_count ?? 0) > 0)->count() + $prospect('report_opened_at')->count(),
            'Кликнали' => $prospect('last_clicked_at')->count(),
            'Отговорили' => $prospect('replied_at')->count() + $sent->filter(fn ($e) => $e->offer?->accepted_at || $e->offer?->question_at)->count(),
            'Неизпратени' => $emails->count() - $sent->count(),
        ];
    }

    public function templateLabel(): string
    {
        return ClientEmails::label($this->template);
    }
}
