<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class CareerApplicationOutbox extends Model
{
    protected $table = 'career_application_outbox';

    protected $fillable = [
        'career_application_id',
        'dedupe_key',
        'channel',
        'webhook_id',
        'payload',
        'status',
        'attempts',
        'available_at',
        'sent_at',
        'last_error',
    ];

    protected $casts = [
        'payload' => 'array',
        'attempts' => 'integer',
        'available_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(CareerApplication::class, 'career_application_id');
    }

    public function webhook(): BelongsTo
    {
        return $this->belongsTo(ZapierWebhook::class);
    }
}
