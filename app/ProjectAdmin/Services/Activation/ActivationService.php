<?php

namespace App\ProjectAdmin\Services\Activation;

use App\Models\Subscription;
use App\Shared\Services\ActivationService as SharedActivationService;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Jobs\ProvisionTenantJob;
use App\Models\SubscriptionActivation;
class ActivationService //هاذ Service خاص بالـAdmin Management ويستخدم Shared Service للتوليد والإرسال.
{
    public function __construct(
        private readonly SharedActivationService $activationService,
        private readonly AuditLogService $auditLogService
    ) {
    }


    public function index(
        array $filters
    ): LengthAwarePaginator {

        return Subscription::query()

            ->with([
                'registrationUser',
                'plan',
                'activation',
                'tenant',
            ])

            /*
            | 'expired' ضروري هون: من لحظة ما صار أمر subscriptions:expire
            | يكتب العمود، أي اشتراك منتهي كان بيختفي من شاشة التفعيلات
            | نهائياً مع كل تاريخه. can_generate و can_send في
            | ActivationResource أصلاً بيشترطوا 'pending_activation'،
            | فالصف بيظهر للقراءة بس وما بينفتح أي إجراء جديد.
            */
            ->whereIn(
                'status',
                [
                    'pending_activation',
                    'active',
                    'expired',
                ]
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {

                    $query->where(
                        function ($query) use ($search) {

                            if (is_numeric($search)) {
                                $query->orWhere(
                                    'id',
                                    (int) $search
                                );
                            }

                            $query->orWhereHas(
                                'registrationUser',
                                function ($query) use ($search) {

                                    $query
                                        ->where(
                                            'name',
                                            'ilike',
                                            "%{$search}%"
                                        )
                                        ->orWhere(
                                            'email',
                                            'ilike',
                                            "%{$search}%"
                                        )
                                        ->orWhere(
                                            'phone',
                                            'ilike',
                                            "%{$search}%"
                                        );
                                }
                            );
                        }
                    );
                }
            )

            ->when(
                $filters['status'] ?? null,
                function ($query, $status) {

                    if ($status === 'not_generated') {

                        $query->whereDoesntHave(
                            'activation'
                        );

                        return;
                    }


                    if ($status === 'expired') {

                        $query->whereHas(
                            'activation',
                            function ($query) {

                                $query
                                    ->where(
                                        'status',
                                        'pending'
                                    )
                                    ->where(
                                        'expires_at',
                                        '<',
                                        now()
                                    );
                            }
                        );

                        return;
                    }


                    /*
                    | ActivationResource بينزّل صف 'pending' منتهي الصلاحية
                    | لـ 'expired' في العرض. بدون استثناء المنتهية هون،
                    | فلترة 'pending' بترجّع صفوف الجدول بيعرضها 'expired'
                    | — وبتصير 'pending' مجموعة أوسع من 'expired' بدل ما
                    | يكونوا منفصلين.
                    */

                    if ($status === 'pending') {

                        $query->whereHas(
                            'activation',
                            fn ($query) =>
                                $query
                                    ->where('status', 'pending')
                                    ->where('expires_at', '>=', now())
                        );

                        return;
                    }


                    $query->whereHas(
                        'activation',
                        fn ($query) =>
                            $query->where(
                                'status',
                                $status
                            )
                    );
                }
            )

            ->latest()

            ->paginate(
                $filters['per_page'] ?? 15
            );
    }


    public function show(
        int $subscriptionId
    ): Subscription {

        return Subscription::query()
            ->with([
                'registrationUser',
                'plan',
                'order',
                'payment',
                'activation',
                'tenant',
            ])
            ->findOrFail(
                $subscriptionId
            );
    }


    public function generate(
        int $subscriptionId
    ): array {

        $subscription =
            $this->show(
                $subscriptionId
            );


        $existingActivation =
            $subscription->activation;

        $oldValues =
            $existingActivation
                ? [
                    'subscription_id' =>
                        $subscription->id,

                    'status' =>
                        $existingActivation->status,

                    'expires_at' =>
                        $existingActivation->expires_at,
                ]
                : null;


        $result = $this
            ->activationService
            ->generate(
                $subscription
            );

        $activation =
            $result['activation'];


        $this->auditLogService->log(
            actionKey: 'activations.generated',
            entityType: 'activation',
            entityId: $activation->id,
            oldValues: $oldValues,
            newValues: [
                'subscription_id' =>
                    $subscription->id,

                'status' =>
                    $activation->status,

                'expires_at' =>
                    $activation->expires_at,
            ]
        );


        return $result;
    }


    public function send(
        int $subscriptionId
    ) {

        $subscription =
            $this->show(
                $subscriptionId
            );


        $existingActivation =
            $subscription->activation;

        $oldValues =
            $existingActivation
                ? [
                    'subscription_id' =>
                        $subscription->id,

                    'status' =>
                        $existingActivation->status,

                    'expires_at' =>
                        $existingActivation->expires_at,

                    'sent_at' =>
                        $existingActivation->sent_at,
                ]
                : null;


        $activation = $this
            ->activationService
            ->send(
                $subscription
            );


        $this->auditLogService->log(
            actionKey: 'activations.sent',
            entityType: 'activation',
            entityId: $activation->id,
            oldValues: $oldValues,
            newValues: [
                'subscription_id' =>
                    $subscription->id,

                'status' =>
                    $activation->status,

                'expires_at' =>
                    $activation->expires_at,

                'sent_at' =>
                    $activation->sent_at,
            ]
        );


        return $activation;
    }


    public function activationUrl(
        Subscription $subscription
    ): ?string {

        if (! $subscription->activation) {
            return null;
        }


        return $this
            ->activationService
            ->getActivationUrl(
                $subscription->activation
            );
    }

    public function resend(
    int $subscriptionId
) {
    $subscription =
        $this->show(
            $subscriptionId
        );


    $existingActivation =
        $subscription->activation;


    if (! $existingActivation) {
        abort(
            409,
            'Activation link has not been generated yet.'
        );
    }


    $oldValues = [
        'subscription_id' =>
            $subscription->id,

        'status' =>
            $existingActivation->status,

        'expires_at' =>
            $existingActivation->expires_at,

        'generated_at' =>
            $existingActivation->generated_at,

        'sent_at' =>
            $existingActivation->sent_at,
    ];


    $activation =
        $this->activationService
            ->resend(
                $subscription
            );


    $this->auditLogService->log(
        actionKey: 'activations.resent',
        entityType: 'activation',
        entityId: $activation->id,
        oldValues: $oldValues,
        newValues: [
            'subscription_id' =>
                $subscription->id,

            'status' =>
                $activation->status,

            'expires_at' =>
                $activation->expires_at,

            'generated_at' =>
                $activation->generated_at,

            'sent_at' =>
                $activation->sent_at,
        ]
    );


    return $activation;
}

public function retry(
    int $subscriptionId
): SubscriptionActivation {

    $subscription =
        Subscription::query()
            ->with([
                'activation',
                'tenant',
            ])
            ->findOrFail(
                $subscriptionId
            );


    if (
        $subscription->status
        !== 'pending_activation'
    ) {
        abort(
            409,
            'Subscription is not waiting for activation.'
        );
    }


    $activation =
        $subscription->activation;


    if (! $activation) {
        abort(
            409,
            'Activation record does not exist.'
        );
    }


    if (
        $activation->status
        !== 'failed'
    ) {
        abort(
            409,
            'Only failed activations can be retried.'
        );
    }


    $oldValues = [
        'status' =>
            $activation->status,

        'failure_reason' =>
            $activation->failure_reason,
    ];


    /*
    |--------------------------------------------------------------------------
    | Reset Failed Activation For Retry
    |--------------------------------------------------------------------------
    |
    | مهم:
    | ما منغير:
    |
    | token_hash
    | token_encrypted
    | sent_at
    | used_at
    | expires_at
    |
    | لأن هذا Retry للـProvisioning وليس رابط تفعيل جديد.
    |
    */

    $activation->update([
        'status' =>
            'processing',

        'failure_reason' =>
            null,

        'completed_at' =>
            null,
    ]);


    try {

        ProvisionTenantJob::dispatch(
            $activation->id
        );

    } catch (\Throwable $exception) {

        $activation->update([
            'status' =>
                'failed',

            'failure_reason' =>
                'Failed to dispatch provisioning retry: '
                . $exception->getMessage(),
        ]);

        throw $exception;
    }


    $activation =
        $activation->fresh();


    $this->auditLogService->log(
        actionKey: 'activations.retried',
        entityType: 'activation',
        entityId: $activation->id,
        oldValues: $oldValues,
        newValues: [
            'status' =>
                $activation->status,

            'failure_reason' =>
                $activation->failure_reason,
        ]
    );


    return $activation;
}

}