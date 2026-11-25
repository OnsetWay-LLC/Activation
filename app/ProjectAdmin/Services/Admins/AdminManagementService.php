<?php

namespace App\ProjectAdmin\Services\Admins;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Shared\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminManagementService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function create(array $data): AdminUser
    {
        $currentAdmin = auth('admin-api')->user();

        if ($currentAdmin->role?->key !== 'super_admin') {
            throw ValidationException::withMessages([
                'admin' => 'Only the Super Admin can create admins.',
            ]);
        }

        $role = AdminRole::query()
            ->whereKey($data['role_id'])
            ->where('is_active', true)
            ->firstOrFail();

        if ($role->key === 'super_admin') {
            throw ValidationException::withMessages([
                'role_id' => 'Another Super Admin cannot be created.',
            ]);
        }

        return DB::transaction(function () use ($data, $role) {

            $admin = AdminUser::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'admin_role_id' => $role->id,
                'role_key' => $role->key,
                'status' => 'active',
            ]);

            $permissionIds = AdminPermission::query()
                ->whereIn('key', $data['permissions'] ?? [])
                ->pluck('id');

            $admin->directPermissions()->sync($permissionIds);

            $admin->load([
                'role',
                'directPermissions',
            ]);

            $this->auditLogService->log(
                actionKey: 'admins.created',
                entityType: 'admin_user',
                entityId: $admin->id,
                oldValues: null,
                newValues: [
                    'name' =>
                        $admin->name,

                    'email' =>
                        $admin->email,

                    'password' =>
                        '[redacted]',

                    'admin_role_id' =>
                        $admin->admin_role_id,

                    'role_key' =>
                        $admin->role_key,

                    'status' =>
                        $admin->status,

                    'permissions' =>
                        $admin->directPermissions
                            ->pluck('key')
                            ->all(),
                ]
            );

            return $admin;
        });
    }
    public function getCreationOptions(): array
{
    $currentAdmin = auth('admin-api')->user();

    if ($currentAdmin->role?->key !== 'super_admin') {
        abort(403, 'Only the Super Admin can manage admins.');
    }

    $roles = AdminRole::query()
        ->where('is_active', true)
        ->where('key', '!=', 'super_admin')
        ->orderBy('name')
        ->get();

    $permissions = AdminPermission::query()
        ->orderBy('module')
        ->orderBy('name')
        ->get();

    return [
        'roles' => $roles,
        'permissions' => $permissions,
    ];
}
/*
|--------------------------------------------------------------------------
| List Admins
|--------------------------------------------------------------------------
|
| نقطة جديدة — ما كان في طريقة تجيب قائمة الأدمن، بس show بمعرّف.
| شاشة إدارة الأدمن بلا قائمة عديمة الفائدة عملياً.
|
| محصورة بالسوبر أدمن زي باقي عمليات هذا القسم (نفس شرط
| getCreationOptions و delete).
|
*/

public function getAll()
{
    $currentAdmin = auth('admin-api')->user();

    if ($currentAdmin?->role?->key !== 'super_admin') {
        abort(403, 'Only the Super Admin can manage admins.');
    }

    return AdminUser::query()
        ->with([
            'role',
            'directPermissions',
        ])
        ->orderBy('name')
        ->get();
}


public function getById(int $id): AdminUser
{
    $this->ensureSuperAdmin();

    return AdminUser::query()
        ->with([
            'role.permissions',
            'directPermissions',
        ])
        ->findOrFail($id);
}

public function update(
    int $id,
    array $data
): AdminUser {
    $this->ensureSuperAdmin();

    $admin = AdminUser::query()
        ->with('role')
        ->findOrFail($id);

    // Super Admin الأساسي ما نعدل عليه من Admin Management
    if ($admin->role?->key === 'super_admin') {
        throw ValidationException::withMessages([
            'admin' => 'The Super Admin account cannot be modified here.',
        ]);
    }

    return DB::transaction(function () use ($admin, $data) {

        $oldValues = [
            'name' =>
                $admin->name,

            'email' =>
                $admin->email,

            'status' =>
                $admin->status,

            'admin_role_id' =>
                $admin->admin_role_id,

            'role_key' =>
                $admin->role_key,

            'permissions' =>
                $admin->directPermissions()
                    ->pluck('admin_permissions.key')
                    ->all(),
        ];

        if (isset($data['role_id'])) {

            $role = AdminRole::query()
                ->whereKey($data['role_id'])
                ->where('is_active', true)
                ->firstOrFail();

            if ($role->key === 'super_admin') {
                throw ValidationException::withMessages([
                    'role_id' => 'Super Admin role cannot be assigned.',
                ]);
            }

            $admin->admin_role_id = $role->id;

            // مؤقتاً لأن role_key لسه موجود عندنا
            $admin->role_key = $role->key;
        }

        if (array_key_exists('name', $data)) {
            $admin->name = $data['name'];
        }

        if (array_key_exists('email', $data)) {
            $admin->email = strtolower($data['email']);
        }

        if (array_key_exists('status', $data)) {
            $admin->status = $data['status'];
        }

        $admin->save();

        if (array_key_exists('permissions', $data)) {

            $permissionIds = AdminPermission::query()
                ->whereIn('key', $data['permissions'])
                ->pluck('id');

            $admin->directPermissions()->sync($permissionIds);
        }

        $admin = $admin->fresh()
            ->load([
                'role.permissions',
                'directPermissions',
            ]);

        $this->auditLogService->log(
            actionKey: 'admins.updated',
            entityType: 'admin_user',
            entityId: $admin->id,
            oldValues: $oldValues,
            newValues: [
                'name' =>
                    $admin->name,

                'email' =>
                    $admin->email,

                'status' =>
                    $admin->status,

                'admin_role_id' =>
                    $admin->admin_role_id,

                'role_key' =>
                    $admin->role_key,

                'permissions' =>
                    $admin->directPermissions
                        ->pluck('key')
                        ->all(),
            ]
        );

        return $admin;
    });
}
private function ensureSuperAdmin(): void
{
    $admin = auth('admin-api')->user();

    if (! $admin) {
        abort(401, 'Unauthenticated.');
    }

    if ($admin->role?->key !== 'super_admin') {
        abort(403, 'Only the Super Admin can perform this action.');
    }
}
public function delete(int $id): void
{
    $this->ensureSuperAdmin();

    $currentAdmin = auth('admin-api')->user();

    $admin = AdminUser::query()
        ->with('role')
        ->findOrFail($id);

    if ($admin->id === $currentAdmin->id) {
        throw ValidationException::withMessages([
            'admin' => 'You cannot delete your own account.',
        ]);
    }

    if ($admin->role?->key === 'super_admin') {
        throw ValidationException::withMessages([
            'admin' => 'The Super Admin account cannot be deleted.',
        ]);
    }

    $oldValues = [
        'name' =>
            $admin->name,

        'email' =>
            $admin->email,

        'status' =>
            $admin->status,

        'admin_role_id' =>
            $admin->admin_role_id,

        'role_key' =>
            $admin->role_key,

        'permissions' =>
            $admin->directPermissions()
                ->pluck('admin_permissions.key')
                ->all(),
    ];

    $admin->delete();

    $this->auditLogService->log(
        actionKey: 'admins.deleted',
        entityType: 'admin_user',
        entityId: $admin->id,
        oldValues: $oldValues,
        newValues: null
    );
}
}