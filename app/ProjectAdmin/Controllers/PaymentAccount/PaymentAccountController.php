<?php

namespace App\ProjectAdmin\Controllers\PaymentAccount;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\PaymentAccount\CreatePaymentAccountRequest;
use App\ProjectAdmin\Requests\PaymentAccount\UpdatePaymentAccountRequest;
use App\ProjectAdmin\Resources\PaymentAccount\PaymentAccountResource;
use App\ProjectAdmin\Services\PaymentAccount\PaymentAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentAccountController extends Controller
{
    public function __construct(
        private readonly PaymentAccountService $paymentAccountService
    ) {
    }

    public function index(): AnonymousResourceCollection
    {
        return PaymentAccountResource::collection(
            $this->paymentAccountService->getAll()
        );
    }

    public function show(int $id): PaymentAccountResource
    {
        return new PaymentAccountResource(
            $this->paymentAccountService->getById($id)
        );
    }

    public function store(
        CreatePaymentAccountRequest $request
    ): JsonResponse {

        $account = $this->paymentAccountService->create(
            $request->validated(),
            auth('admin-api')->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Payment account created successfully.',
            'data' => new PaymentAccountResource($account),
        ], 201);
    }

    public function update(
        UpdatePaymentAccountRequest $request,
        int $id
    ): JsonResponse {

        $account = $this->paymentAccountService->update(
            $id,
            $request->validated(),
            auth('admin-api')->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Payment account updated successfully.',
            'data' => new PaymentAccountResource($account),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->paymentAccountService->delete($id);

        return response()->json([
            'success' => true,
            'message' => 'Payment account deleted successfully.',
        ]);
    }
}
