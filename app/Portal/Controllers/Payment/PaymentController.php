<?php

namespace App\Portal\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\RegistrationUser;
use App\Portal\Requests\Payment\CreatePaymentRequest;
use App\Portal\Resources\Payment\PaymentResource;
use App\Portal\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {
    }

    public function store(
        CreatePaymentRequest $request,
        int $orderId
    ): JsonResponse {

        /** @var RegistrationUser $registrationUser */
        $registrationUser =
            auth('client-api')->user();

        if (! $registrationUser) {
            abort(
                401,
                'Unauthenticated.'
            );
        }

        $payment =
            $this->paymentService->create(
                $registrationUser,
                $orderId,
                $request->validated(),
                $request->file('payment_proof')
            );

        return response()->json([
            'success' => true,

            'message' =>
                'Payment created successfully.',

            'data' =>
                new PaymentResource($payment),
        ], 201);
    }
}