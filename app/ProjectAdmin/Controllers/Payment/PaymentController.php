<?php

namespace App\ProjectAdmin\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Payment\ListPaymentsRequest;
use App\ProjectAdmin\Requests\Payment\RejectPaymentRequest;
use App\ProjectAdmin\Requests\Payment\VerifyPaymentRequest;
use App\ProjectAdmin\Resources\Payment\PaymentResource;
use App\ProjectAdmin\Services\Payment\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {
    }


    public function index(
        ListPaymentsRequest $request
    ) {
        return PaymentResource::collection(
            $this->paymentService->index(
                $request->validated()
            )
        );
    }


    public function show(
        int $id
    ): JsonResponse {

        $admin =
            auth('admin-api')->user();

        abort_unless(
            $admin
            && $admin->hasAdminPermission(
                'payments.view'
            ),
            403
        );


        $payment =
            $this->paymentService->show(
                $id
            );


        return response()->json([
            'success' => true,

            'data' =>
                new PaymentResource(
                    $payment
                ),
        ]);
    }


    public function verify(
    VerifyPaymentRequest $request,
    int $id
): JsonResponse {

    $payment =
        $this->paymentService->verify(
            $id,
            auth('admin-api')->id(),
            $request->validated()
        );


    return response()->json([
        'success' => true,

        'message' =>
            'Payment verified successfully.',

        'data' =>
            new PaymentResource(
                $payment
            ),
    ]);
}


    public function reject(
        RejectPaymentRequest $request,
        int $id
    ): JsonResponse {

        $payment =
            $this->paymentService->reject(
                $id,
                auth('admin-api')->id(),
                $request->validated()['reason']
            );


        return response()->json([
            'success' => true,

            'message' =>
                'Payment rejected successfully.',

            'data' =>
                new PaymentResource(
                    $payment
                ),
        ]);
    }
}