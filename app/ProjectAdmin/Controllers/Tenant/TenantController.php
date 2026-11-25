<?php

namespace App\ProjectAdmin\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Tenant\ListTenantsRequest;
use App\ProjectAdmin\Resources\Tenant\TenantResource;
use App\ProjectAdmin\Services\Tenant\TenantService;
use Illuminate\Http\JsonResponse;

class TenantController extends Controller
{
    public function __construct(
        private readonly TenantService $tenantService
    ) {
    }

    public function index(
        ListTenantsRequest $request
    ) {
        return TenantResource::collection(
            $this->tenantService->index(
                $request->validated()
            )
        );
    }
  public function show(
    string $id
): JsonResponse
{
    return response()->json([
        'data' => $this->tenantService->show($id),
    ]);

}
}