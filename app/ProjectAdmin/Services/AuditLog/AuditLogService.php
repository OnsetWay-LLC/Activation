<?php

namespace App\ProjectAdmin\Services\AuditLog;

use App\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AuditLogService
{
    public function index(
        array $filters
    ): LengthAwarePaginator {

        return AuditLog::query()
            ->with('adminUser')

            ->when(
                $filters['admin_user_id'] ?? null,
                fn ($query, $adminUserId) =>
                    $query->where(
                        'admin_user_id',
                        $adminUserId
                    )
            )

            ->when(
                $filters['action_key'] ?? null,
                fn ($query, $actionKey) =>
                    $query->where(
                        'action_key',
                        $actionKey
                    )
            )

            ->when(
                $filters['entity_type'] ?? null,
                fn ($query, $entityType) =>
                    $query->where(
                        'entity_type',
                        $entityType
                    )
            )

            ->when(
                $filters['from_date'] ?? null,
                fn ($query, $fromDate) =>
                    $query->whereDate(
                        'created_at',
                        '>=',
                        $fromDate
                    )
            )

            ->when(
                $filters['to_date'] ?? null,
                fn ($query, $toDate) =>
                    $query->whereDate(
                        'created_at',
                        '<=',
                        $toDate
                    )
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {

                    $query->where(
                        function ($query) use ($search) {

                            $query
                                ->where(
                                    'action_key',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'entity_type',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'entity_id',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhere(
                                    'ip_address',
                                    'ilike',
                                    "%{$search}%"
                                )

                                ->orWhereHas(
                                    'adminUser',
                                    function ($query) use ($search) {
                                        $query
                                            ->where(
                                                'name',
                                                'ilike',
                                                "%{$search}%"
                                            )
                                            ->orWhere(
                                                'email',
                                                'ilike',
                                                "%{$search}%"
                                            );
                                    }
                                );
                        }
                    );
                }
            )

            ->latest('created_at')

            ->paginate(
                $filters['per_page'] ?? 10
            );
    }

    public function findOrFail(
        int $id
    ): AuditLog {

        return AuditLog::query()
            ->with('adminUser')
            ->findOrFail($id);
    }
}