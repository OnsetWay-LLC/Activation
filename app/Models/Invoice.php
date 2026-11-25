<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    use HasFactory;
    protected $fillable = [
        'invoice_number',
        'registration_user_id',
        'order_id',
        'payment_id',
        'plan_name',
        'billing_period',
        'base_amount',
        'billing_discount_amount',
        'additional_discount_amount',
        'total_amount',
        'status',
        'issued_at',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'base_amount' => 'decimal:2',
            'billing_discount_amount' => 'decimal:2',
            'additional_discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'issued_at' => 'datetime',
            'paid_at' => 'datetime',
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

    public function payment(): BelongsTo
    {
        return $this->belongsTo(
            Payment::class
        );
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(
            PaymentReceipt::class
        );
    }
}