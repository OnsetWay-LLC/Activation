<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/*
| صندوق صادر للأحداث (outbox): كل حدث بينحفظ قبل ما ينبعت، فلو المنتج
| واقف ما بيضيع — DeliverWebhookJob بيعيد بمهلة متصاعدة، و
| webhooks:retry بيلقط اللي فاتهم.
*/
class WebhookDelivery extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_FAILED = 'failed';

    public const MAX_ATTEMPTS = 10;

    protected $fillable = [
        'product_id',
        'tenant_id',
        'event',
        'payload',
        'status',
        'attempts',
        'last_status_code',
        'last_error',
        'next_attempt_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'next_attempt_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
