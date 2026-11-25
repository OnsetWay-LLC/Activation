<?php

namespace App\ProjectAdmin\Resources\MailSetting;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MailSettingResource extends JsonResource
{
    public function toArray(
        Request $request
    ): array {

        return [
            'id' => $this->id,

            'mailer' => $this->mailer,

            'host' => $this->host,
            'port' => $this->port,
            'encryption' => $this->encryption,

            'username' => $this->username,

            /*
             * ممنوع نرجع password.
             */
            'password_configured' =>
                filled(
                    $this->getRawOriginal(
                        'password'
                    )
                ),

            'from_address' =>
                $this->from_address,

            'from_name' =>
                $this->from_name,

            'is_active' =>
                $this->is_active,

            'updated_by' =>
                $this->updatedBy
                    ? [
                        'id' =>
                            $this->updatedBy->id,

                        'name' =>
                            $this->updatedBy->name,
                    ]
                    : null,

            'updated_at' =>
                $this->updated_at,
        ];
    }
}