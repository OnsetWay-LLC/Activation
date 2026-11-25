<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;
use Illuminate\Notifications\Notifiable;

class AdminUser extends Authenticatable implements JWTSubject
{
  use HasFactory, SoftDeletes, Notifiable;

    protected $table = 'admin_users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_key',
        'status',
        'last_login_at',
         'password_changed_at',
         'admin_role_id',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
              'password_changed_at' => 'datetime',
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'ui' => $this->id,
            'r_i' => $this->role_key,
            'type' => 'project_admin',
            'issued_at' => now()->toIso8601String(),
        ];
    }

    public function role()
{
    return $this->belongsTo(
        AdminRole::class,
        'admin_role_id'
    );
}

public function directPermissions()
{
    return $this->belongsToMany(
        AdminPermission::class,
        'admin_user_permissions',
        'admin_user_id',
        'admin_permission_id'
    );
}
public function hasAdminPermission(string $permissionKey): bool
{
    if ($this->role?->key === 'super_admin') {
        return true;
    }

    $hasRolePermission = $this->role
        ?->permissions()
        ->where('admin_permissions.key', $permissionKey)
        ->exists();

    if ($hasRolePermission) {
        return true;
    }

    return $this->directPermissions()
        ->where('admin_permissions.key', $permissionKey)
        ->exists();
}
}