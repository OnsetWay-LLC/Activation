<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPasswordResetToken extends Model
{
    protected $table = 'admin_password_reset_tokens';

    public $timestamps = false;

    protected $fillable = [
        'admin_user_id',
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

    public function admin()
    {
        return $this->belongsTo(
            AdminUser::class,
            'admin_user_id'
        );
    }
}