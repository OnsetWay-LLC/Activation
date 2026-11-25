<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionActivation extends Model
{
    use HasFactory;
    protected $fillable = [
        'subscription_id',
        'token_hash',
        'token_encrypted',
        'status',
        'expires_at',
        'generated_at',
        'sent_at',
        'used_at',
        'completed_at',
        'failure_reason',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'generated_at' => 'datetime',
            'sent_at' => 'datetime',
            'used_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(
            Subscription::class
        );
    }
}