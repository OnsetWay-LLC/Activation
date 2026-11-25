<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Subscription extends Model
{
    use HasFactory;
    protected $fillable = [
        'registration_user_id',
        'order_id',
        /* تخفيض بيستنّى آخر الفترة المدفوعة. */
        'pending_order_id',
        'pending_effective_at',
        'payment_id',
        'plan_id',

        'tenant_id',

        'billing_period',
        'user_limit',
        'branch_limit',
        'warehouse_limit',

        /* فرق الحدود عن الخطة (طلبات تعديل الحدود) — بيضل مع التجديد. */
        'extra_users',
        'extra_branches',
        'extra_warehouses',

        'status',

        'starts_at',
        'expires_at',
        'last_renewed_at',

        'created_by_admin_id',
    ];

    protected function casts(): array
    {
        return [
            'user_limit' => 'integer',
            'branch_limit' => 'integer',
            'warehouse_limit' => 'integer',
            'extra_users' => 'integer',
            'extra_branches' => 'integer',
            'extra_warehouses' => 'integer',

            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'last_renewed_at' => 'datetime',
            'pending_effective_at' => 'datetime',
        ];
    }

    public function registrationUser(): BelongsTo
    {
        return $this->belongsTo(
            RegistrationUser::class
        );
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            Order::class
        );
    }

    public function pendingOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'pending_order_id');
    }

    public function logs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubscriptionLog::class)->orderByDesc('id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            Payment::class
        );
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(
            Plan::class
        );
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(
            Tenant::class
        );
    }

    public function createdByAdmin(): BelongsTo
    {
        return $this->belongsTo(
            AdminUser::class,
            'created_by_admin_id'
        );
    }
    public function activation(): HasOne
{
    return $this->hasOne(
        SubscriptionActivation::class
    );
}
}