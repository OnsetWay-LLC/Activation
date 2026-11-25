<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * توكن إعادة تعيين كلمة مرور لصاحب صالون. شوف المهاجرة للتفاصيل.
 */
class RegistrationPasswordResetToken extends Model
{
    /* created_at بينكتب يدوياً وما في updated_at في الجدول */
    public $timestamps = false;

    protected $fillable = [
        'registration_user_id',
        'token_hash',
        'expires_at',
        'used_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            RegistrationUser::class,
            'registration_user_id'
        );
    }
}
