<?php

namespace App\Models;

use App\Support\OnlineOffers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Онлайн офертата зад линка в писмата offer-* (виж App\Support\OnlineOffers). */
class ClientOffer extends Model
{
    protected $fillable = [
        'token', 'project_id', 'client_email_id', 'locale', 'template', 'package_index', 'package_name', 'client_name', 'business',
        'monthly', 'yearly', 'price_from', 'price_text', 'valid_until', 'data', 'snapshot',
        'first_opened_at', 'last_opened_at', 'open_count', 'accepted_at', 'question_at',
    ];

    protected $casts = [
        'data' => 'array',
        'snapshot' => 'array',
        'price_from' => 'boolean',
        'valid_until' => 'date',
        'first_opened_at' => 'datetime',
        'last_opened_at' => 'datetime',
        'accepted_at' => 'datetime',
        'question_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function clientEmail(): BelongsTo
    {
        return $this->belongsTo(ClientEmail::class);
    }

    public function expiresAt()
    {
        return $this->created_at->copy()->addDays(OnlineOffers::DAYS);
    }

    public function isExpired(): bool
    {
        return $this->expiresAt()->isPast();
    }

    /** Кратки белези за админа, най-важното първо: Приета, Въпрос, Отворена N пъти, Изпратена. */
    public function statusChips(): array
    {
        $at = fn ($t) => $t->copy()->timezone('Europe/Sofia')->format('d.m H:i');
        $chips = [];
        if ($this->accepted_at) {
            $chips[] = ['Приета ' . $at($this->accepted_at), 'bg-green-100 text-green-800'];
        }
        if ($this->question_at) {
            $chips[] = ['Въпрос ' . $at($this->question_at), 'bg-orange-100 text-orange-800'];
        }
        if ($this->open_count > 0) {
            $times = $this->open_count === 1 ? 'веднъж' : $this->open_count . ' пъти';
            $chips[] = ['Отворена ' . $times . ', последно ' . $at($this->last_opened_at), 'bg-blue-100 text-blue-800'];
        } else {
            $chips[] = ['Изпратена, още не е отваряна', 'bg-gray-100 text-gray-700'];
        }
        if ($this->isExpired()) {
            $chips[] = ['Връзката е изтекла', 'bg-gray-100 text-gray-500'];
        }

        return $chips;
    }

    public function label(): string
    {
        return trim(($this->business ?: $this->client_name) . ($this->package_name ? ' · ' . $this->package_name : ''));
    }
}
