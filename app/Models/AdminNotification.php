<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotification extends Model
{
    protected $table = 'admin_notifications';

    public $timestamps = false;

    protected $fillable = [
        'admin_user_id',
        'type',
        'title',
        'message',
        'entity_type',
        'entity_id',
        'data',
        'read_at',
        'created_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function adminUser(): BelongsTo
    {
        return $this->belongsTo(
            AdminUser::class,
            'admin_user_id'
        );
    }
}