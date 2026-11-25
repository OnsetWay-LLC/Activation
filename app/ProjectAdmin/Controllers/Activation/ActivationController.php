<?php

namespace App\ProjectAdmin\Controllers\Activation;

use App\Http\Controllers\Controller;
use App\ProjectAdmin\Requests\Activation\GenerateActivationRequest;
use App\ProjectAdmin\Requests\Activation\ListActivationsRequest;
use App\ProjectAdmin\Requests\Activation\SendActivationRequest;
use App\ProjectAdmin\Resources\Activation\ActivationResource;
use App\ProjectAdmin\Services\Activation\ActivationService;
use App\Jobs\ProvisionTenantJob;
use Illuminate\Http\JsonResponse;

class ActivationController extends Controller
{
    public function __construct(
        private readonly ActivationService $activationService
    ) {
    }


    public function index(
        ListActivationsRequest $request
    ) {
        return ActivationResource::collection(
            $this
                ->activationService
                ->index(
                    $request->validated()
                )
        );
    }


    public function show(
        int $subscriptionId
    ): JsonResponse {

        $admin =
            auth('admin-api')->user();


        abort_unless(
            $admin
            && $admin->hasAdminPermission(
                'activations.view'
            ),
            403
        );


        $subscription =
            $this
                ->activationService
                ->show(
                    $subscriptionId
                );


        $activationUrl =
            $this
                ->activationService
                ->activationUrl(
                    $subscription
                );


        return response()->json([
            'success' => true,

            'data' => [
                'details' =>
                    new ActivationResource(
                        $subscription
                    ),

                'activation_url' =>
                    $activationUrl,
            ],
        ]);
    }


    public function generate(
        GenerateActivationRequest $request,
        int $subscriptionId
    ): JsonResponse {

        $result =
            $this
                ->activationService
                ->generate(
                    $subscriptionId
                );


        return response()->json([
            'success' => true,

            'message' =>
                'Activation link generated successfully.',

            'data' => [
                'activation_id' =>
                    $result['activation']->id,

                'activation_url' =>
                    $result['activation_url'],

                'expires_at' =>
                    $result['activation']->expires_at,
            ],
        ]);
    }


    public function send(
        SendActivationRequest $request,
        int $subscriptionId
    ): JsonResponse {

        $activation =
            $this
                ->activationService
                ->send(
                    $subscriptionId
                );


        return response()->json([
            'success' => true,

            'message' =>
                'Activation email sent successfully.',

            'data' => [
                'activation_id' =>
                    $activation->id,

                'sent_at' =>
                    $activation->sent_at,
            ],
        ]);
    }

    public function resend(
    SendActivationRequest $request,
    int $subscriptionId
): JsonResponse {

    $activation =
        $this
            ->activationService
            ->resend(
                $subscriptionId
            );


    return response()->json([
        'success' => true,

        'message' =>
            'Activation email resent successfully.',

        'data' => [
            'activation_id' =>
                $activation->id,

            'status' =>
                $activation->status,

            'sent_at' =>
                $activation->sent_at,

            'expires_at' =>
                $activation->expires_at,
        ],
    ]);
}
public function retry(
    GenerateActivationRequest $request,
    int $subscriptionId
): JsonResponse {

    $activation =
        $this
            ->activationService
            ->retry(
                $subscriptionId
            );


    return response()->json([
        'success' => true,

        'message' =>
            'Activation provisioning retry started successfully.',

        'data' => [
            'activation_id' =>
                $activation->id,

            'status' =>
                $activation->status,

            'failure_reason' =>
                $activation->failure_reason,
        ],
    ]);
}
}