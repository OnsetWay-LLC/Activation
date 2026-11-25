<?php

namespace App\ProjectAdmin\Resources\Roles;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'key' => $this->key,
            'description' => $this->description,
            'is_system' => $this->is_system,
            'is_active' => $this->is_active,

            'permissions' => $this->whenLoaded(
                'permissions',
                fn () => $this->permissions->map(fn ($permission) => [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'key' => $permission->key,
                    'module' => $permission->module,
                ])->values()
            ),

            'admins_count' => $this->whenCounted('admins'),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}