<?php

namespace App\ProjectAdmin\Resources\Admins;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminCreationOptionsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'roles' => $this->resource['roles']->map(function ($role) {
                return [
                    'id' => $role->id,
                    'name' => $role->name,
                    'key' => $role->key,
                    'description' => $role->description,
                ];
            })->values(),

            'permissions' => $this->resource['permissions']
                ->groupBy('module')
                ->map(function ($permissions, $module) {
                    return [
                        'module' => $module,

                        'permissions' => $permissions->map(function ($permission) {
                            return [
                                'id' => $permission->id,
                                'name' => $permission->name,
                                'key' => $permission->key,
                            ];
                        })->values(),
                    ];
                })
                ->values(),
        ];
    }
}