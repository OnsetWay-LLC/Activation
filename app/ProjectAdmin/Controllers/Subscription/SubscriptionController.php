<?php

namespace App\ProjectAdmin\Controllers\Subscription;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Subscription\ListSubscriptionsRequest;
use App\ProjectAdmin\Resources\Subscription\SubscriptionResource;
use App\ProjectAdmin\Services\Subscription\SubscriptionService;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService
    ) {
    }

    public function index(
        ListSubscriptionsRequest $request
    ) {
        return SubscriptionResource::collection(
            $this->subscriptionService->index(
                $request->validated()
            )
        );
    }
}