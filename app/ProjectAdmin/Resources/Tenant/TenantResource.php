<?php

namespace App\ProjectAdmin\Resources\Tenant;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {

        return [
            'id' =>
                $this->id,

            'code' =>
                $this->code,

            'business_name' =>
                $this->business_name,

            'database_name' =>
                $this->database_name,

            'external_ref' =>
                $this->external_ref,

            'product' => $this->product ? [
                'id' => $this->product->id,
                'code' => $this->product->code,
                'name' => $this->product->name,
            ] : null,

            'status' =>
                $this->status,

            'owner' => [
                'id' =>
                    $this->ownerRegistrationUser?->id,

                'name' =>
                    $this->ownerRegistrationUser?->name,

                'email' =>
                    $this->ownerRegistrationUser?->email,

                'phone' =>
                    $this->ownerRegistrationUser?->phone,
            ],

            'provisioning' => [
                'started_at' =>
                    $this->provisioning_started_at,

                'completed_at' =>
                    $this->provisioning_completed_at,
            ],

            'activated_at' =>
                $this->activated_at,

            'setup_completed_at' =>
                $this->setup_completed_at,

            'created_at' =>
                $this->created_at,

            'updated_at' =>
                $this->updated_at,
        ];
    }
}