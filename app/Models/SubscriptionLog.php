<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscription_id',
        'tenant_id',
        'order_id',
        'payment_id',
        'action_type',
        'from_plan_id',
        'to_plan_id',
        'previous_limits',
        'new_limits',
        'effective_at',
        'deactivated',

        'previous_expires_at',
        'new_expires_at',

        'duration_value',
        'duration_unit',

        'amount',
        'currency',

        'payment_method',
        'reference_number',

        'performed_by_admin_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'previous_expires_at' => 'datetime',
            'new_expires_at' => 'datetime',
            'effective_at' => 'datetime',
            'previous_limits' => 'array',
            'new_limits' => 'array',
            'deactivated' => 'array',
            'amount' => 'decimal:3',
        ];
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function performedBy()
    {
        return $this->belongsTo(
            AdminUser::class,
            'performed_by_admin_id'
        );
    }
}