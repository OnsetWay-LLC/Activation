<?php

namespace App\ProjectAdmin\Controllers\UserRegistration;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Registration\UpdateRegistrationRequest;
use App\ProjectAdmin\Resources\Registration\RegistrationResource;
use App\ProjectAdmin\Services\Registration\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrationService
    ) {
    }


    public function index(
        Request $request
    ): AnonymousResourceCollection {

        $filters = [
            'search' => $request->query('search'),

            'status' => $request->query('status'),

            'verified' => $request->has('verified')
                ? $request->boolean('verified')
                : null,

            'per_page' => min(
                max((int) $request->query('per_page', 20), 1),
                100
            ),
        ];

        $registrations =
            $this->registrationService->getAll($filters);

        return RegistrationResource::collection(
            $registrations
        );
    }


    public function show(int $id): RegistrationResource
    {
        $registration =
            $this->registrationService->getById($id);

        return new RegistrationResource(
            $registration
        );
    }


    public function update(
        UpdateRegistrationRequest $request,
        int $id
    ): RegistrationResource {

        $registration =
            $this->registrationService->update(
                $id,
                $request->validated()
            );

        return new RegistrationResource(
            $registration
        );
    }


    public function destroy(int $id): JsonResponse
    {
        $this->registrationService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Registration deleted successfully.',
        ]);
    }
}