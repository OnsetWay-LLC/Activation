<?php

namespace App\ProjectAdmin\Services\Payment;

use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use App\Shared\Services\SubscriptionService;
use App\Shared\Services\ActivationService;
use App\Shared\Services\AuditLogService;
use Illuminate\Validation\ValidationException;
use App\Portal\Notifications\Billing\InvoiceIssuedNotification;
use App\Portal\Notifications\Billing\ReceiptIssuedNotification;
use App\Shared\Services\Billing\InvoiceService;
use App\Shared\Services\Billing\ReceiptService;

class PaymentService
{
    private const MANUAL_METHODS = [
        'cash',
        'bank_transfer',
        'cliq',
    ];

    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly ActivationService $activationService,
        private readonly AuditLogService $auditLogService,
        private readonly InvoiceService $invoiceService,
        private readonly ReceiptService $receiptService
    ) {
    }


    public function index(
        array $filters
    ): LengthAwarePaginator {

        return Payment::query()

            ->with([
                'order.registrationUser',
                'order.plan',
            ])

            ->when(
                $filters['status'] ?? null,
                fn ($query, $status) =>
                    $query->where(
                        'payment_status',
                        $status
                    )
            )

            ->when(
                $filters['payment_method'] ?? null,
                fn ($query, $method) =>
                    $query->where(
                        'payment_method',
                        $method
                    )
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

                                $query->orWhere(
                                    'order_id',
                                    (int) $search
                                );
                            }

                            $query->orWhere(
                                'transaction_reference',
                                'ilike',
                                "%{$search}%"
                            );

                            $query->orWhereHas(
                                'order.registrationUser',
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

            ->latest()

            ->paginate(
                $filters['per_page'] ?? 15
            );
    }


    public function show(int $id): Payment
    {
        return Payment::query()
            ->with([
                'order.registrationUser',
                'order.plan',
                'verifiedBy',
                'rejectedBy',
            ])
            ->findOrFail($id);
    }


   public function verify(
    int $id,
    int $adminId,
    array $data
): Payment {

    return DB::transaction(
        function () use (
            $id,
            $adminId,
            $data
        ) {

            $payment = Payment::query()
                ->lockForUpdate()
                ->findOrFail($id);


            /*
            |--------------------------------------------------------------------------
            | Manual Payment Method Check
            |--------------------------------------------------------------------------
            */

            if (! in_array(
                $payment->payment_method,
                self::MANUAL_METHODS,
                true
            )) {
                abort(
                    409,
                    'This payment method cannot be verified manually.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Payment Status Check
            |--------------------------------------------------------------------------
            */

            if (
                $payment->payment_status
                !== 'pending'
            ) {
                abort(
                    409,
                    'Only pending payments can be verified.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Transaction Reference
            |--------------------------------------------------------------------------
            |
            | Cash:
            |   No transaction reference.
            |
            | CliQ / Bank Transfer:
            |   Transaction reference is required.
            |
            */

            $transactionReference =
                isset($data['transaction_reference'])
                    ? trim($data['transaction_reference'])
                    : null;


            if (
                in_array(
                    $payment->payment_method,
                    [
                        'bank_transfer',
                        'cliq',
                    ],
                    true
                )
                && empty($transactionReference)
            ) {
                throw ValidationException::withMessages([
                    'transaction_reference' =>
                        'Transaction reference is required for this payment method.',
                ]);
            }


            if (
                $payment->payment_method
                === 'cash'
            ) {
                $transactionReference = null;
            }


            /*
            |--------------------------------------------------------------------------
            | Lock Order
            |--------------------------------------------------------------------------
            */

            $order = $payment
                ->order()
                ->lockForUpdate()
                ->firstOrFail();


            /*
            |--------------------------------------------------------------------------
            | Prevent Duplicate Successful Payment
            |--------------------------------------------------------------------------
            */

            $alreadyPaid =
                $order->payments()
                    ->where(
                        'payment_status',
                        'paid'
                    )
                    ->where(
                        'id',
                        '!=',
                        $payment->id
                    )
                    ->exists();


            if ($alreadyPaid) {
                abort(
                    409,
                    'This order already has a successful payment.'
                );
            }


            /*
            |--------------------------------------------------------------------------
            | Audit Old Values
            |--------------------------------------------------------------------------
            */

            $oldValues = [
                'payment_status' =>
                    $payment->payment_status,

                'transaction_reference' =>
                    $payment->transaction_reference,

                'notes' =>
                    $payment->notes,

                'paid_at' =>
                    $payment->paid_at,

                'verified_by' =>
                    $payment->verified_by,

                'verified_at' =>
                    $payment->verified_at,
            ];


            /*
            |--------------------------------------------------------------------------
            | Verify Payment
            |--------------------------------------------------------------------------
            */

            $payment->update([
                'payment_status' =>
                    'paid',

                'transaction_reference' =>
                    $transactionReference,

                'notes' =>
                    array_key_exists(
                        'notes',
                        $data
                    )
                        ? $data['notes']
                        : $payment->notes,

                'paid_at' =>
                    now(),

                'verified_by' =>
                    $adminId,

                'verified_at' =>
                    now(),

                'rejected_by' =>
                    null,

                'rejected_at' =>
                    null,

                'rejection_reason' =>
                    null,
            ]);


            /*
            |--------------------------------------------------------------------------
            | Audit Log
            |--------------------------------------------------------------------------
            */

            $this->auditLogService->log(
                actionKey: 'payments.verified',
                entityType: 'payment',
                entityId: $payment->id,
                oldValues: $oldValues,
                newValues: [
                    'payment_status' =>
                        $payment->payment_status,

                    'transaction_reference' =>
                        $payment->transaction_reference,

                    'notes' =>
                        $payment->notes,

                    'paid_at' =>
                        $payment->paid_at,

                    'verified_by' =>
                        $payment->verified_by,

                    'verified_at' =>
                        $payment->verified_at,
                ],
                adminUserId: $adminId
            );


            /*
            |--------------------------------------------------------------------------
            | Mark Order Paid
            |--------------------------------------------------------------------------
            */

            $order->update([
                'status' => 'paid',
            ]);

/*
|--------------------------------------------------------------------------
| Create Invoice
|--------------------------------------------------------------------------
*/

$invoice =
    $this->invoiceService
        ->createFromPaidOrder(
            $order->fresh(),
            $payment->fresh()
        );


/*
|--------------------------------------------------------------------------
| Create Receipt
|--------------------------------------------------------------------------
*/

$receipt =
    $this->receiptService
        ->createFromPayment(
            $order->fresh(),
            $payment->fresh(),
            $invoice
        );


            /*
            |--------------------------------------------------------------------------
            | Email Them To The Client
            |--------------------------------------------------------------------------
            |
            | آمن جوّه الترانزاكشن: الإشعارين ShouldQueue + afterCommit()،
            | فـ SendQueuedNotifications بيأجّل الدفع لـ Redis لبعد الـ COMMIT.
            | لو رجعت الترانزاكشن، ما بينبعت ولا إيميل.
            |
            | Notification مش Mail::send عن قصد: AppServiceProvider بيعلّق على
            | حدث NotificationSending عشان يحمّل إعدادات SMTP من جدول
            | mail_settings. الإرسال المباشر بيتخطّى هذا وبيرجع لبيانات .env.
            |
            | ملاحظة تشغيلية: QUEUE_CONNECTION=redis، فلازم worker شغّال وإلا
            | بيضلوا واقفين في الطابور.
            |
            */

            $client = $order->registrationUser;

            if ($client) {

                $client->notify(
                    new InvoiceIssuedNotification(
                        $invoice->id
                    )
                );

                $client->notify(
                    new ReceiptIssuedNotification(
                        $receipt->id
                    )
                );
            }
            /*
            |--------------------------------------------------------------------------
            | Create Subscription
            |--------------------------------------------------------------------------
            */

            $this->subscriptionService
                ->createFromPaidOrder(
                    $order->fresh(),
                    $payment->fresh()
                );


           return $payment->load([
    'order.registrationUser',
    'order.plan',
    'verifiedBy',
    'invoice',
    'receipt',
]);
        }
    );
}


    public function reject(
        int $id,
        int $adminId,
        string $reason
    ): Payment {

        return DB::transaction(
            function () use (
                $id,
                $adminId,
                $reason
            ) {

                $payment = Payment::query()
                    ->lockForUpdate()
                    ->findOrFail($id);


                if (! in_array(
                    $payment->payment_method,
                    self::MANUAL_METHODS,
                    true
                )) {
                    abort(
                        409,
                        'This payment method cannot be rejected manually.'
                    );
                }


                if (
                    $payment->payment_status
                    !== 'pending'
                ) {
                    abort(
                        409,
                        'Only pending payments can be rejected.'
                    );
                }


                $oldValues = [
                    'payment_status' =>
                        $payment->payment_status,

                    'rejected_by' =>
                        $payment->rejected_by,

                    'rejected_at' =>
                        $payment->rejected_at,

                    'rejection_reason' =>
                        $payment->rejection_reason,
                ];


                $payment->update([
                    'payment_status' =>
                        'failed',

                    'rejected_by' =>
                        $adminId,

                    'rejected_at' =>
                        now(),

                    'rejection_reason' =>
                        $reason,
                ]);


                $this->auditLogService->log(
                    actionKey: 'payments.rejected',
                    entityType: 'payment',
                    entityId: $payment->id,
                    oldValues: $oldValues,
                    newValues: [
                        'payment_status' =>
                            $payment->payment_status,

                        'rejected_by' =>
                            $payment->rejected_by,

                        'rejected_at' =>
                            $payment->rejected_at,

                        'rejection_reason' =>
                            $payment->rejection_reason,
                    ],
                    adminUserId: $adminId
                );


                return $payment->load([
                    'order.registrationUser',
                    'order.plan',
                    'rejectedBy',
                ]);
            }
        );
    }
}