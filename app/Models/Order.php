<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
class Order extends Model
{
    use HasFactory;

    protected $fillable = [

        'registration_user_id',

        'plan_id',

        /* تجديد لصالون قائم (ترقية/تخفيض) — SubscriptionChangeService. */
        'order_type',
        'tenant_id',
        'change_type',
        'previous_plan_id',
        'keep_selection',

        'user_limit',

        'branch_limit',

        'warehouse_limit',

        'price_per_user',

        'price_per_branch',

        'price_per_warehouse',

        'billing_period',

        'base_price',

        'billing_discount_percent',

        'billing_discount_amount',

        'price_after_billing_discount',

        'additional_discount_type',

        'additional_discount_value',

        'additional_discount_amount',

        'final_price',

        'status',
    ];


    protected function casts(): array
    {
        return [
            'keep_selection' => 'array',

            'user_limit' => 'integer',

            'branch_limit' => 'integer',

            'warehouse_limit' => 'integer',

            'price_per_user' => 'decimal:2',

            'price_per_branch' => 'decimal:2',

            'price_per_warehouse' => 'decimal:2',

            'base_price' => 'decimal:2',

            'billing_discount_percent' => 'decimal:2',

            'billing_discount_amount' => 'decimal:2',

            'price_after_billing_discount' => 'decimal:2',

            'additional_discount_value' => 'decimal:2',

            'additional_discount_amount' => 'decimal:2',

            'final_price' => 'decimal:2',
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Registration User
    |--------------------------------------------------------------------------
    */

    public function registrationUser(): BelongsTo
    {
        return $this->belongsTo(
            RegistrationUser::class,
            'registration_user_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Plan
    |--------------------------------------------------------------------------
    */

    public function plan(): BelongsTo
    {
        return $this->belongsTo(
            Plan::class
        );
    }

    public function payments(): HasMany
{
    return $this->hasMany(
        Payment::class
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