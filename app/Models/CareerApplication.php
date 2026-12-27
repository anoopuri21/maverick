<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class CareerApplication extends Model
{
    protected $fillable = [
        'reference',
        'position_id',
        'position_title',
        'name',
        'email',
        'phone',
        'linkedin',
        'message',
        'idempotency_key',
        'request_hash',
        'resume_disk',
        'resume_path',
        'resume_original_name',
        'resume_mime_type',
        'resume_size',
        'status',
        'submitted_at',
    ];

    protected $hidden = [
        'idempotency_key',
        'request_hash',
        'resume_disk',
        'resume_path',
    ];

    protected $casts = [
        'resume_size' => 'integer',
        'submitted_at' => 'datetime',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(OpenPosition::class);
    }

    public function outbox(): HasMany
    {
        return $this->hasMany(CareerApplicationOutbox::class);
    }

    public function mailWasSent(): bool
    {
        return $this->outbox()
            ->where('channel', 'mail')
            ->where('status', 'sent')
            ->exists();
    }
}
