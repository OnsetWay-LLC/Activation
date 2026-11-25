<?php

namespace App\Portal\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'business_name' => $this->business_name,
            'address' => $this->address,

            'email' => $this->email,

            'phone' => $this->phone,

            'status' => $this->status,

            'email_verified_at' =>
                $this->email_verified_at,
        ];
    }
}