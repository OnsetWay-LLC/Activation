<?php

namespace App\Shared\Services;

use App\Models\AdminNotification;
use App\Models\AdminUser;

class AdminNotificationService
{
    public function notifyPermission(
        string $permission,
        string $type,
        string $title,
        string $message,
        ?string $entityType = null,
        string|int|null $entityId = null,
        array $data = []
    ): int {

        $admins = AdminUser::query()->get();

       $recipients = $admins->filter(
    fn (AdminUser $admin) =>
        $admin->hasAdminPermission('notifications.view')
        &&
        $admin->hasAdminPermission($permission)
);

        $created = 0;

        foreach ($recipients as $admin) {

            $exists = AdminNotification::query()

                ->where(
                    'admin_user_id',
                    $admin->id
                )

                ->where(
                    'type',
                    $type
                )

                ->when(
                    $entityType !== null,
                    fn ($query) =>
                        $query->where(
                            'entity_type',
                            $entityType
                        )
                )

                ->when(
                    $entityId !== null,
                    fn ($query) =>
                        $query->where(
                            'entity_id',
                            (string) $entityId
                        )
                )

                ->exists();

            if ($exists) {
                continue;
            }

            AdminNotification::create([
                'admin_user_id' =>
                    $admin->id,

                'type' =>
                    $type,

                'title' =>
                    $title,

                'message' =>
                    $message,

                'entity_type' =>
                    $entityType,

                'entity_id' =>
                    $entityId !== null
                        ? (string) $entityId
                        : null,

                'data' =>
                    ! empty($data)
                        ? $data
                        : null,

                'created_at' =>
                    now(),
            ]);

            $created++;
        }

        return $created;
    }
}