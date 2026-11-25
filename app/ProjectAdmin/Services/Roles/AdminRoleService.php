<?php

namespace App\ProjectAdmin\Services\Roles;

use App\Models\AdminPermission;
use App\Models\AdminRole;
use App\Shared\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminRoleService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function getAll()
    {
        $this->ensureSuperAdmin();

        return AdminRole::query()
            ->with('permissions')
            ->withCount('admins')
            ->orderBy('name')
            ->get();
    }

public function getById(int $id): AdminRole
{
    $this->ensureSuperAdmin();

    return AdminRole::query()
        ->with('permissions')
        ->withCount('admins')
        ->findOrFail($id);
}

    public function create(array $data): AdminRole
    {
        $this->ensureSuperAdmin();

        $key = Str::of($data['name'])
            ->lower()
            ->replace(' ', '_')
            ->toString();

        if (AdminRole::where('key', $key)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'A role with this name already exists.',
            ]);
        }

        return DB::transaction(function () use ($data, $key) {

            $role = AdminRole::create([
                'name' => $data['name'],
                'key' => $key,
                'description' => $data['description'] ?? null,
                'is_system' => false,
                'is_active' => true,
            ]);

            $permissionIds = AdminPermission::query()
                ->whereIn('key', $data['permissions'])
                ->pluck('id');

            $role->permissions()->sync($permissionIds);

            $newPermissionKeys = $role->permissions()
                ->pluck('admin_permissions.key')
                ->sort()
                ->values()
                ->all();

            $this->auditLogService->log(
                actionKey: 'roles.created',
                entityType: 'admin_role',
                entityId: $role->id,
                oldValues: null,
                newValues: [
                    'name' =>
                        $role->name,

                    'key' =>
                        $role->key,

                    'description' =>
                        $role->description,

                    'is_active' =>
                        $role->is_active,

                    'permissions' =>
                        $newPermissionKeys,
                ]
            );

            return $role
                ->load('permissions')
                ->loadCount('admins');
        });
    }

    public function update(
    int $id,
    array $data
): AdminRole {
    $this->ensureSuperAdmin();

    $role = AdminRole::findOrFail($id);

    if ($role->is_system) {
        throw ValidationException::withMessages([
            'role' => 'System roles cannot be modified.',
        ]);
    }

    return DB::transaction(function () use ($role, $data) {

        $oldValues = [
            'name' =>
                $role->name,

            'description' =>
                $role->description,

            'is_active' =>
                $role->is_active,
        ];

        if (array_key_exists('permissions', $data)) {

            $oldValues['permissions'] = $role->permissions()
                ->pluck('admin_permissions.key')
                ->sort()
                ->values()
                ->all();
        }

        $role->update([
            'name' => $data['name'] ?? $role->name,

            'description' => array_key_exists('description', $data)
                ? $data['description']
                : $role->description,

            'is_active' => $data['is_active'] ?? $role->is_active,
        ]);

        if (array_key_exists('permissions', $data)) {

            $permissionIds = AdminPermission::query()
                ->whereIn('key', $data['permissions'])
                ->pluck('id');

            $role->permissions()->sync($permissionIds);
        }

        $newValues = [
            'name' =>
                $role->name,

            'description' =>
                $role->description,

            'is_active' =>
                $role->is_active,
        ];

        if (array_key_exists('permissions', $data)) {

            $newValues['permissions'] = $role->permissions()
                ->pluck('admin_permissions.key')
                ->sort()
                ->values()
                ->all();
        }

        $this->auditLogService->log(
            actionKey: 'roles.updated',
            entityType: 'admin_role',
            entityId: $role->id,
            oldValues: $oldValues,
            newValues: $newValues
        );

        return $role->fresh()
            ->load('permissions')
            ->loadCount('admins');
    });
}
    public function delete(int $id): void
{
    $this->ensureSuperAdmin();

    $role = AdminRole::findOrFail($id);

    if ($role->is_system) {
        throw ValidationException::withMessages([
            'role' => 'System roles cannot be deleted.',
        ]);
    }

    if ($role->admins()->exists()) {
        throw ValidationException::withMessages([
            'role' => 'This role is assigned to admins and cannot be deleted.',
        ]);
    }

    $oldValues = [
        'name' =>
            $role->name,

        'key' =>
            $role->key,

        'description' =>
            $role->description,

        'is_active' =>
            $role->is_active,

        'permissions' =>
            $role->permissions()
                ->pluck('admin_permissions.key')
                ->sort()
                ->values()
                ->all(),
    ];

    $role->delete();

    $this->auditLogService->log(
        actionKey: 'roles.deleted',
        entityType: 'admin_role',
        entityId: $role->id,
        oldValues: $oldValues,
        newValues: null
    );
}

    private function ensureSuperAdmin(): void
    {
        $admin = auth('admin-api')->user();

        if (! $admin) {
            abort(401, 'Unauthenticated.');
        }

        if ($admin->role?->key !== 'super_admin') {
            abort(403, 'Only the Super Admin can manage roles.');
        }
    }
}