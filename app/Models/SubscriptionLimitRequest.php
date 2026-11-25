<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/*
| طلب تعديل حد بالاشتراك (+/− يوزرز أو فروع أو مستودعات) — الدورة بـ
| SubscriptionLimitRequestService.
*/
class SubscriptionLimitRequest extends Model
{
    public const PENDING = 'pending';
    public const QUOTED = 'quoted';
    public const AWAITING_PAYMENT = 'awaiting_payment';
    public const APPLIED = 'applied';
    public const REJECTED = 'rejected';
    public const DECLINED = 'declined';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';
    public const OPEN = [self::PENDING, self::QUOTED, self::AWAITING_PAYMENT];
    public const STATUSES = [self::PENDING, self::QUOTED, self::AWAITING_PAYMENT, self::APPLIED, self::REJECTED, self::DECLINED, self::CANCELLED, self::EXPIRED];

    public const INCREASE = 'increase';
    public const DECREASE = 'decrease';

    /* المورد ← عمود الحد بالطلب/الاشتراك · عمود الفرق · أقل حد مسموح. */
    public const RESOURCES = [
        'users' => ['column' => 'user_limit', 'extra' => 'extra_users', 'price' => 'price_per_user', 'min' => 1],
        'branches' => ['column' => 'branch_limit', 'extra' => 'extra_branches', 'price' => 'price_per_branch', 'min' => 1],
        'warehouses' => ['column' => 'warehouse_limit', 'extra' => 'extra_warehouses', 'price' => 'price_per_warehouse', 'min' => 0],
    ];

    protected $fillable = [
        'tenant_id', 'subscription_id', 'registration_user_id', 'requested_by_user_id', 'requested_by_name', 'requested_by_email',
        'resource', 'direction', 'quantity', 'current_limit', 'requested_limit', 'note', 'keep_selection', 'status',
        'suggested_price', 'price', 'admin_note', 'valid_until', 'quoted_by', 'quoted_at', 'rejected_by', 'rejected_at', 'rejection_reason',
        'responded_at', 'order_id', 'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer', 'current_limit' => 'integer', 'requested_limit' => 'integer', 'keep_selection' => 'array',
            'suggested_price' => 'decimal:2', 'price' => 'decimal:2',
            'valid_until' => 'datetime', 'quoted_at' => 'datetime', 'rejected_at' => 'datetime', 'responded_at' => 'datetime', 'applied_at' => 'datetime',
        ];
    }

    /** الفرق الموقّع (+N زيادة · −N تخفيض). */
    public function delta(): int
    {
        return $this->direction === self::DECREASE ? -$this->quantity : $this->quantity;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function registrationUser(): BelongsTo
    {
        return $this->belongsTo(RegistrationUser::class);
    }

    public function quotedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'quoted_by');
    }

    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'rejected_by');
    }
}
