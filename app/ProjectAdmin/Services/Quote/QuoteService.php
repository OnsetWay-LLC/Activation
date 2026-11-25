<?php

namespace App\ProjectAdmin\Services\Quote;

use App\Models\Quote;
use App\Portal\Notifications\Quote\QuoteApprovedNotification;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuoteService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function index(
        array $filters
    ): LengthAwarePaginator {

        return Quote::query()
            ->with([
                'registrationUser',
                'plan',
            ])

            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where(
                        'status',
                        $status
                    )
            )

            ->when(
                $filters['billing_period'] ?? null,
                fn ($query, $billingPeriod) =>
                    $query->where(
                        'billing_period',
                        $billingPeriod
                    )
            )

            ->when(
                $filters['plan_id'] ?? null,
                fn ($query, $planId) =>
                    $query->where(
                        'plan_id',
                        $planId
                    )
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {

                    $query->where(
                        function ($query) use ($search) {

                            $query
                                ->whereRaw(
                                    'CAST(id AS TEXT) ILIKE ?',
                                    ["%{$search}%"]
                                )

                                ->orWhereHas(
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
                                )

                                ->orWhereHas(
                                    'plan',
                                    function ($query) use ($search) {

                                        $query->where(
                                            'name',
                                            'ilike',
                                            "%{$search}%"
                                        );
                                    }
                                );
                        }
                    );
                }
            )

            ->latest('id')

            ->paginate(
                $filters['per_page'] ?? 15
            );
    }

    public function findOrFail(
        int $id
    ): Quote {

        return Quote::query()
            ->with([
                'registrationUser',
                'plan',
                'approvedBy',
                'rejectedBy',
            ])
            ->findOrFail($id);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Quote
    |--------------------------------------------------------------------------
    */

    public function update(
        int $id,
        array $data
    ): Quote {

        return DB::transaction(function () use (
            $id,
            $data
        ) {

            $quote = Quote::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($quote->status !== 'pending') {
                throw ValidationException::withMessages([
                    'quote' => [
                        'Only pending quotes can be updated.',
                    ],
                ]);
            }

            $oldValues = [
                'final_price' =>
                    $quote->final_price,
            ];

            $quote->update([
                'final_price' =>
                    $data['final_price'],
            ]);

            $this->auditLogService->log(
                actionKey: 'quotes.updated',
                entityType: 'quote',
                entityId: $quote->id,
                oldValues: $oldValues,
                newValues: [
                    'final_price' =>
                        $quote->final_price,
                ]
            );

            return $quote->fresh([
                'registrationUser',
                'plan',
                'approvedBy',
                'rejectedBy',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Approve Quote
    |--------------------------------------------------------------------------
    */

    public function approve(
        int $id,
        array $data,
        int $adminId
    ): Quote {

        return DB::transaction(function () use (
            $id,
            $data,
            $adminId
        ) {

            $quote = Quote::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($quote->status !== 'pending') {
                throw ValidationException::withMessages([
                    'quote' => [
                        'Only pending quotes can be approved.',
                    ],
                ]);
            }

            $oldValues = [
                'status' =>
                    $quote->status,

                'final_price' =>
                    $quote->final_price,

                'approved_by' =>
                    $quote->approved_by,

                'approved_at' =>
                    $quote->approved_at,
            ];

            $quote->update([
                'final_price' =>
                    $data['final_price'],

                'status' =>
                    'approved',

                'approved_by' =>
                    $adminId,

                'approved_at' =>
                    now(),

                'rejected_by' =>
                    null,

                'rejected_at' =>
                    null,

                'rejection_reason' =>
                    null,
            ]);

            $this->auditLogService->log(
                actionKey: 'quotes.approved',
                entityType: 'quote',
                entityId: $quote->id,
                oldValues: $oldValues,
                newValues: [
                    'status' =>
                        $quote->status,

                    'final_price' =>
                        $quote->final_price,

                    'approved_by' =>
                        $quote->approved_by,

                    'approved_at' =>
                        $quote->approved_at,
                ],
                adminUserId: $adminId
            );

            /*
            |--------------------------------------------------------------------------
            | Send Email Automatically
            |--------------------------------------------------------------------------
            |
            | Notification uses ShouldQueue + afterCommit().
            |
            */

            $quote->registrationUser->notify(
                new QuoteApprovedNotification(
                    $quote->id
                )
            );

            return $quote->fresh([
                'registrationUser',
                'plan',
                'approvedBy',
                'rejectedBy',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Reject Quote
    |--------------------------------------------------------------------------
    */

    public function reject(
        int $id,
        array $data,
        int $adminId
    ): Quote {

        return DB::transaction(function () use (
            $id,
            $data,
            $adminId
        ) {

            $quote = Quote::query()
                ->lockForUpdate()
                ->findOrFail($id);

            if ($quote->status !== 'pending') {
                throw ValidationException::withMessages([
                    'quote' => [
                        'Only pending quotes can be rejected.',
                    ],
                ]);
            }

            $oldValues = [
                'status' =>
                    $quote->status,

                'final_price' =>
                    $quote->final_price,

                'rejected_by' =>
                    $quote->rejected_by,

                'rejected_at' =>
                    $quote->rejected_at,

                'rejection_reason' =>
                    $quote->rejection_reason,
            ];

            $quote->update([
                'status' =>
                    'rejected',

                'rejected_by' =>
                    $adminId,

                'rejected_at' =>
                    now(),

                'rejection_reason' =>
                    $data['rejection_reason'],

                'approved_by' =>
                    null,

                'approved_at' =>
                    null,

                'final_price' =>
                    null,
            ]);

            $this->auditLogService->log(
                actionKey: 'quotes.rejected',
                entityType: 'quote',
                entityId: $quote->id,
                oldValues: $oldValues,
                newValues: [
                    'status' =>
                        $quote->status,

                    'final_price' =>
                        $quote->final_price,

                    'rejected_by' =>
                        $quote->rejected_by,

                    'rejected_at' =>
                        $quote->rejected_at,

                    'rejection_reason' =>
                        $quote->rejection_reason,
                ],
                adminUserId: $adminId
            );

            return $quote->fresh([
                'registrationUser',
                'plan',
                'approvedBy',
                'rejectedBy',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Send / Resend Approved Quote
    |--------------------------------------------------------------------------
    */

    public function send(
        int $id
    ): Quote {

        return DB::transaction(function () use ($id) {

            $quote = Quote::query()
                ->with([
                    'registrationUser',
                    'plan',
                    'approvedBy',
                    'rejectedBy',
                ])
                ->lockForUpdate()
                ->findOrFail($id);

            if (
                $quote->status !== 'approved'
                || $quote->final_price === null
            ) {
                throw ValidationException::withMessages([
                    'quote' => [
                        'Only approved quotes can be sent.',
                    ],
                ]);
            }

            $oldSentAt =
                $quote->sent_at;

            $quote->update([
                'sent_at' =>
                    now(),
            ]);

            $this->auditLogService->log(
                actionKey: 'quotes.sent',
                entityType: 'quote',
                entityId: $quote->id,
                oldValues: [
                    'sent_at' =>
                        $oldSentAt,
                ],
                newValues: [
                    'sent_at' =>
                        $quote->sent_at,
                ]
            );

            $quote->registrationUser->notify(
                new QuoteApprovedNotification(
                    $quote->id
                )
            );

            return $quote->fresh([
                'registrationUser',
                'plan',
                'approvedBy',
                'rejectedBy',
            ]);
        });
    }
}