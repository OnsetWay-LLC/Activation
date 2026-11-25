<?php

namespace App\Portal\Controllers\Registration;

use App\Http\Controllers\Controller;
use App\Portal\Requests\Registration\CreateRegistrationRequest;
use App\Portal\Services\Registration\RegistrationService;
use Illuminate\Http\JsonResponse;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService
    ) {
    }

    public function store(
        CreateRegistrationRequest $request
    ): JsonResponse {

        $this->registrationService->create(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Account created successfully. Please check your email to verify your account.',
        ], 201);
    }
}