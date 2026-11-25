<?php

namespace App\ProjectAdmin\Controllers\Roles;

use App\Http\Controllers\Controller;
use App\Models\AdminRole;
use App\ProjectAdmin\Requests\Roles\CreateRoleRequest;
use App\ProjectAdmin\Requests\Roles\UpdateRoleRequest;
use App\ProjectAdmin\Resources\Roles\RoleResource;
use App\ProjectAdmin\Services\Roles\AdminRoleService;
use Illuminate\Http\JsonResponse;

class AdminRoleController extends Controller
{
    public function __construct(
        private readonly AdminRoleService $adminRoleService
    ) {
    }

    public function index(): JsonResponse
    {
        $roles = $this->adminRoleService->getAll();

        return response()->json([
            'success' => true,
            'data' => RoleResource::collection($roles),
        ]);
    }

   public function show(int $id): JsonResponse
{
    $role = $this->adminRoleService->getById($id);

    return response()->json([
        'success' => true,
        'data' => new RoleResource($role),
    ]);
}

    public function store(
        CreateRoleRequest $request
    ): JsonResponse {
        $role = $this->adminRoleService->create(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Role created successfully.',
            'data' => new RoleResource($role),
        ], 201);
    }

public function update(
    UpdateRoleRequest $request,
    int $id
): JsonResponse {
    $role = $this->adminRoleService->update(
        $id,
        $request->validated()
    );

    return response()->json([
        'success' => true,
        'message' => 'Role updated successfully.',
        'data' => new RoleResource($role),
    ]);
}
    public function destroy(int $id): JsonResponse
{
    $this->adminRoleService->delete($id);

    return response()->json([
        'success' => true,
        'message' => 'Role deleted successfully.',
    ]);
}
}