<?php

namespace App\ProjectAdmin\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Auth\CreateSuperAdminRequest;
use App\ProjectAdmin\Resources\Auth\AdminResource;
use App\ProjectAdmin\Services\Auth\AdminSetupService;
use Illuminate\Http\JsonResponse;

class AdminSetupController extends Controller
{
    public function __construct(
        private readonly AdminSetupService $adminSetupService
    ) {
    }

    public function store(CreateSuperAdminRequest $request): JsonResponse
    {
        $admin = $this->adminSetupService->createSuperAdmin(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Super admin account created successfully.',
            'data' => new AdminResource($admin),
        ], 201);
    }
}