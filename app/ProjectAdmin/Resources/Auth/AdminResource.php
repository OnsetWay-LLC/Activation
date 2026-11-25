<?php

namespace App\ProjectAdmin\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role_name' => $this->role_key,
            'status' => $this->status,
            'last_login_at' => $this->last_login_at,
        ];
    }
}