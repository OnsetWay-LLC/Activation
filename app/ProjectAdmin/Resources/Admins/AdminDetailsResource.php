<?php

namespace App\ProjectAdmin\Resources\Admins;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminDetailsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,

            'role' => [
                'id' => $this->role?->id,
                'name' => $this->role?->name,
                'key' => $this->role?->key,
            ],

            'permissions' => $this->directPermissions
                ->pluck('key')
                ->values(),

            'status' => $this->status,
            'created_at' => $this->created_at,
        ];
    }
}