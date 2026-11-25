<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [

        'order_id',
        'payment_method',
        'payment_status',
        'amount',
        'transaction_reference',
        'gateway_transaction_id',
        'payment_proof',
        'notes',
        'paid_at',
        'verified_by',
        'verified_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason', 
    ];


    protected function casts(): array
    {
        return [

            'amount' => 'decimal:2',

            'paid_at' => 'datetime',

            'verified_at' => 'datetime',

            'rejected_at' => 'datetime',
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Order
    |--------------------------------------------------------------------------
    */

    public function order(): BelongsTo
    {
        return $this->belongsTo(
            Order::class
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Verified By Admin
    |--------------------------------------------------------------------------
    */

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(
            AdminUser::class,
            'verified_by'
        );
    }

    public function rejectedBy(): BelongsTo
{
    return $this->belongsTo(
        AdminUser::class,
        'rejected_by'
    );
}

public function subscription(): HasOne
{
    return $this->hasOne(
        Subscription::class
    );
}
public function invoice(): HasOne
{
    return $this->hasOne(
        Invoice::class
    );
}

public function receipt(): HasOne
{
    return $this->hasOne(
        PaymentReceipt::class
    );
}
}