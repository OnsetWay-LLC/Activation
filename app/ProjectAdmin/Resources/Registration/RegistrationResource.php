<?php

namespace App\ProjectAdmin\Resources\Registration;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,

            /*
            |--------------------------------------------------------------------------
            | Salon
            |--------------------------------------------------------------------------
            |
            | الاثنان مطلوبان في CreateRegistrationRequest، فما بيكونوا
            | فاضيين لأي حساب اتسجّل من الموقع.
            |
            */

            'business_name' => $this->business_name,
            'address' => $this->address,

            'status' => $this->status,

            'email_verified_at' => $this->email_verified_at,

            'updated_by' => $this->updated_by,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}