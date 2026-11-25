<?php

namespace App\ProjectAdmin\Controllers\AuditLog;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\AuditLog\ListAuditLogsRequest;
use App\ProjectAdmin\Resources\AuditLog\AuditLogResource;
use App\ProjectAdmin\Services\AuditLog\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function index(
        ListAuditLogsRequest $request
    ): AnonymousResourceCollection {

        return AuditLogResource::collection(
            $this->auditLogService->index(
                $request->validated()
            )
        );
    }

    public function show(
        int $id
    ): JsonResponse {

        $auditLog =
            $this->auditLogService
                ->findOrFail($id);

        return response()->json([
            'data' =>
                new AuditLogResource(
                    $auditLog
                ),
        ]);
    }
}