<?php

namespace App\ProjectAdmin\Resources\AuditLog;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuditLogResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {

        return [
            'id' => $this->id,

            'admin' =>
                $this->adminUser
                    ? [
                        'id' =>
                            $this->adminUser->id,

                        'name' =>
                            $this->adminUser->name,

                        'email' =>
                            $this->adminUser->email,
                    ]
                    : null,

            'action_key' =>
                $this->action_key,

            'entity' => [
                'type' =>
                    $this->entity_type,

                'id' =>
                    $this->entity_id,
            ],

            'changes' => [
                'old_values' =>
                    $this->old_values,

                'new_values' =>
                    $this->new_values,
            ],

            'request' => [
                'ip_address' =>
                    $this->ip_address,

                'user_agent' =>
                    $this->user_agent,
            ],

            'created_at' =>
                $this->created_at,
        ];
    }
}