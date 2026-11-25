<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Quote extends Model
{
    protected $fillable = [
        'registration_user_id',
        'plan_id',

        'requested_users',
        'requested_branches',
        'requested_warehouses',
        'billing_period',

        'price_per_user',
        'price_per_branch',
        'price_per_warehouse',
        'base_price',
        'final_price',

        'status',

        'approved_by',
        'approved_at',

        'rejected_by',
        'rejected_at',
        'rejection_reason',

        'valid_until',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'requested_users' => 'integer',
            'requested_branches' => 'integer',
            'requested_warehouses' => 'integer',

            'price_per_user' => 'decimal:2',
            'price_per_branch' => 'decimal:2',
            'price_per_warehouse' => 'decimal:2',
            'base_price' => 'decimal:2',
            'final_price' => 'decimal:2',

            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'valid_until' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function registrationUser(): BelongsTo
    {
        return $this->belongsTo(
            RegistrationUser::class
        );
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(
            Plan::class
        );
    }

    public function approvedBy(): BelongsTo
{
    return $this->belongsTo(
        AdminUser::class,
        'approved_by'
    );
}

public function rejectedBy(): BelongsTo
{
    return $this->belongsTo(
        AdminUser::class,
        'rejected_by'
    );
}
}