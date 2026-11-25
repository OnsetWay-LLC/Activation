<?php

namespace App\Portal\Controllers\Status;

use App\Http\Controllers\Controller;
use App\Models\RegistrationUser;
use App\Portal\Services\Status\OnboardingStatusService;
use Illuminate\Http\JsonResponse;

class OnboardingStatusController extends Controller
{
    public function __construct(
        private readonly OnboardingStatusService $statusService
    ) {
    }

    public function __invoke(): JsonResponse
    {
        /** @var RegistrationUser $user */
        $user = auth('client-api')->user();

        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->statusService->for($user),
        ]);
    }
}
