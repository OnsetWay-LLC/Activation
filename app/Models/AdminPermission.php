<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminPermission extends Model
{
    protected $table = 'admin_permissions';

    protected $fillable = [
        'name',
        'key',
        'module',
        'description',
    ];

    public function roles()
    {
        return $this->belongsToMany(
            AdminRole::class,
            'admin_role_permissions',
            'admin_permission_id',
            'admin_role_id'
        );
    }

    public function admins()
    {
        return $this->belongsToMany(
            AdminUser::class,
            'admin_user_permissions',
            'admin_permission_id',
            'admin_user_id'
        );
    }
}