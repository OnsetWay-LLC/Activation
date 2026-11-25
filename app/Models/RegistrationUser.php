<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Database\Eloquent\Relations\HasMany;
class RegistrationUser extends Authenticatable implements JWTSubject
{
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'product_id',
        'name',
        'business_name',
        'address',
        'email',
        'phone',
        'password',
        

        'email_verification_token_hash',
        'email_verification_expires_at',
        'email_verification_sent_at',
        'email_verified_at',

        'status',

        'updated_by',
    ];

    protected $hidden = [
        'password',
        'email_verification_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',

            'email_verification_expires_at' => 'datetime',
            'email_verification_sent_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'onboarding_reminder_sent_at' => 'datetime',
            'onboarding_expires_at' => 'datetime',
            'last_login_at' => 'datetime',

        ];
    }


    public function getJWTIdentifier()
    {
        return $this->getKey();
    }


    public function getJWTCustomClaims(): array
    {
        return [
            'uid' => $this->id,
            'type' => 'client',
            'issued_at' => now()->toIso8601String(),
        ];
    }
    
    public function updatedBy()
    {
        return $this->belongsTo(
            AdminUser::class,
            'updated_by'
        );
    }

    public function subscriptions(): HasMany
{
    return $this->hasMany(
        Subscription::class
    );
}

public function orders(): HasMany
{
    return $this->hasMany(
        Order::class
    );
}

    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
