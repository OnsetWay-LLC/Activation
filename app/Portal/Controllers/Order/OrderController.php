<?php

namespace App\Portal\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Models\RegistrationUser;
use App\Portal\Requests\Order\CreateOrderRequest;
use App\Portal\Resources\Order\OrderResource;
use App\Portal\Services\Order\OrderService;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {
    }

    public function store(
        CreateOrderRequest $request
    ): JsonResponse {
        /** @var RegistrationUser $registrationUser */
        $registrationUser =
            auth('client-api')->user();

        if (! $registrationUser) {
            abort(401, 'Unauthenticated.');
        }

        $order =
            $this->orderService->create(
                $registrationUser,
                $request->validated()
            );

        return response()->json([
            'success' => true,

            'message' =>
                'Order created successfully.',

            'data' =>
                new OrderResource($order),
        ], 201);
    }
}