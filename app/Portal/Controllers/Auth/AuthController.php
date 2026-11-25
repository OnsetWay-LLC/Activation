<?php

namespace App\Portal\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Portal\Requests\Auth\ForgotPasswordRequest;
use App\Portal\Requests\Auth\LoginRequest;
use App\Portal\Requests\Auth\ResetPasswordRequest;
use App\Portal\Resources\Auth\AuthUserResource;
use App\Portal\Services\Auth\AuthService;
use App\Portal\Services\Auth\PasswordResetService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly PasswordResetService $passwordResetService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | Forgot Password
    |--------------------------------------------------------------------------
    |
    | نفس الرد سواء كان البريد مسجّل أو لا. الفرق بينهم بيحوّل
    | النقطة لأداة تعدّ من عنده حساب.
    |
    */
    public function forgotPassword(
        ForgotPasswordRequest $request
    ): JsonResponse {

        $this->passwordResetService->createResetToken(
            $request->validated()['email']
        );

        return response()->json([
            'success' => true,

            'message' =>
                'If the email exists, a password reset link has been sent.',
        ]);
    }


    public function resetPassword(
        ResetPasswordRequest $request
    ): JsonResponse {

        $this->passwordResetService->resetPassword(
            $request->validated()
        );

        return response()->json([
            'success' => true,

            'message' =>
                'Password reset successfully.',
        ]);
    }


    public function login(
        LoginRequest $request
    ): JsonResponse {

        $result =
            $this->authService->login(
                $request->validated('email'),
                $request->validated('password')
            );


        return response()->json([
            'success' => true,

            'message' =>
                'Logged in successfully.',

            'data' => [
                'access_token' =>
                    $result['token'],

                'token_type' =>
                    'bearer',

                'expires_in' =>
                    auth('client-api')
                        ->factory()
                        ->getTTL() * 60,

                'user' =>
                    new AuthUserResource(
                        $result['user']
                    ),
            ],
        ]);
    }


    public function me(): JsonResponse
    {
        return response()->json([
            'success' => true,

            'data' =>
                new AuthUserResource(
                    $this->authService->me()
                ),
        ]);
    }


    public function refresh(): JsonResponse
    {
        $token =
            $this->authService->refresh();

        return response()->json([
            'success' => true,

            'data' => [
                'access_token' => $token,

                'token_type' => 'bearer',

                'expires_in' =>
                    auth('client-api')
                        ->factory()
                        ->getTTL() * 60,
            ],
        ]);
    }


    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return response()->json([
            'success' => true,

            'message' =>
                'Logged out successfully.',
        ]);
    }
}