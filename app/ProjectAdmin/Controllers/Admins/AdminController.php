<?php

namespace App\ProjectAdmin\Controllers\Admins;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Admins\CreateAdminRequest;
use App\ProjectAdmin\Resources\Admins\AdminDetailsResource;
use App\ProjectAdmin\Services\Admins\AdminManagementService;
use Illuminate\Http\JsonResponse;
use App\ProjectAdmin\Requests\Admins\GetAdminCreationOptionsRequest;
use App\ProjectAdmin\Resources\Admins\AdminCreationOptionsResource;
use App\ProjectAdmin\Requests\Admins\UpdateAdminRequest;

class AdminController extends Controller
{
    public function __construct(
        private readonly AdminManagementService $adminManagementService
    ) {
    }

    /*
    | نقطة جديدة — قائمة الأدمن. ما بتمس أي نقطة قائمة.
    */
    public function index(): JsonResponse
    {
        $admins = $this->adminManagementService->getAll();

        return response()->json([
            'success' => true,
            'data' => AdminDetailsResource::collection($admins),
        ]);
    }


    public function store(
        CreateAdminRequest $request
    ): JsonResponse {

        $admin = $this->adminManagementService->create(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Admin created successfully.',
            'data' => new AdminDetailsResource($admin),
        ], 201);
    }

    public function rolePermissions(
    GetAdminCreationOptionsRequest $request
): JsonResponse {
    $options = $this->adminManagementService
        ->getCreationOptions();

    return response()->json([
        'success' => true,
        'data' => new AdminCreationOptionsResource($options),
    ]);
}

public function show(int $id): JsonResponse
{
    $admin = $this->adminManagementService->getById($id);

    return response()->json([
        'success' => true,
        'data' => new AdminDetailsResource($admin),
    ]);
}

public function update(
    UpdateAdminRequest $request,
    int $id
): JsonResponse {

    $admin = $this->adminManagementService->update(
        $id,
        $request->validated()
    );

    return response()->json([
        'success' => true,
        'message' => 'Admin updated successfully.',
        'data' => new AdminDetailsResource($admin),
    ]);
}

public function destroy(int $id): JsonResponse
{
    $this->adminManagementService->delete($id);

    return response()->json([
        'success' => true,
        'message' => 'Admin deleted successfully.',
    ]);
}
}