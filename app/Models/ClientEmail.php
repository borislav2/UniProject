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

    public function templateLabel(): string
    {
        return ClientEmails::label($this->template);
    }
}
