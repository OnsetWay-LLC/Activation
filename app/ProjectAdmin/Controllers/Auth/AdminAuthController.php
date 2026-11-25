<?php

namespace App\ProjectAdmin\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Auth\LoginRequest;
use App\ProjectAdmin\Resources\Auth\AdminResource;
use App\ProjectAdmin\Services\Auth\AdminAuthService;
use App\ProjectAdmin\Requests\Auth\ForgotPasswordRequest;
use App\ProjectAdmin\Services\Auth\AdminPasswordResetService;
use Illuminate\Http\JsonResponse;
use App\ProjectAdmin\Requests\Auth\ResetPasswordRequest;
use App\ProjectAdmin\Requests\Auth\ChangePasswordRequest;

class AdminAuthController extends Controller
{
  public function __construct(
    private readonly AdminAuthService $adminAuthService,
    private readonly AdminPasswordResetService $adminPasswordResetService,
) {
}

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->adminAuthService->login(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Login successful.',
            'data' => [
                'access_token' => $result['token'],

        
                
            ],
        ]);
    }

    public function me(): JsonResponse
{
    $admin = $this->adminAuthService->me();

    return response()->json([
        'success' => true,
        'data' => new AdminResource($admin),
    ]);
}


public function refresh(): JsonResponse
{
    $token = $this->adminAuthService->refresh();

    return response()->json([
        'success' => true,
        'message' => 'Token refreshed successfully.',
        'data' => [
            'access_token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => auth('admin-api')
                ->factory()
                ->getTTL() * 60,
        ],
    ]);
}

public function logout(): JsonResponse
{
    $this->adminAuthService->logout();

    return response()->json([
        'success' => true,
        'message' => 'Logged out successfully.',
    ]);
}

public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
{
    $this->adminPasswordResetService->createResetToken(
        $request->validated()['email']
    );

    return response()->json([
        'success' => true,
        'message' => 'If the email exists, a password reset link has been sent.',
    ]);
}

public function resetPassword(
    ResetPasswordRequest $request
): JsonResponse {
    $this->adminPasswordResetService->resetPassword(
        $request->validated()
    );

    return response()->json([
        'success' => true,
        'message' => 'Password reset successfully.',
    ]);
}

public function changePassword(
    ChangePasswordRequest $request
): JsonResponse {
    $this->adminAuthService->changePassword(
        $request->validated()
    );

    return response()->json([
        'success' => true,
        'message' => 'Password changed successfully. Please login again.',
    ]);
}
}