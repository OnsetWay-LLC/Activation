<?php

namespace App\Shared\Services;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogService
{
    public function log(
        string $actionKey,
        ?string $entityType = null,
        string|int|null $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $adminUserId = null
    ): AuditLog {

        /** @var Request $request */
        $request = request();

        return AuditLog::create([
            'admin_user_id' =>
                $adminUserId
                ?? auth('admin-api')->id(),

            'action_key' =>
                $actionKey,

            'entity_type' =>
                $entityType,

            'entity_id' =>
                $entityId !== null
                    ? (string) $entityId
                    : null,

            'old_values' =>
                $oldValues,

            'new_values' =>
                $newValues,

            'ip_address' =>
                $request->ip(),

            'user_agent' =>
                $request->userAgent(),

            'created_at' =>
                now(),
        ]);
    }
}