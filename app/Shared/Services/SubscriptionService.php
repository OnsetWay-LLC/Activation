<?php

namespace App\Shared\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;

class SubscriptionService
{
    public function createFromPaidOrder(
        Order $order,
        Payment $payment
    ): Subscription {

        if ($order->status !== 'paid') {
            abort(
                409,
                'Subscription cannot be created before the order is paid.'
            );
        }

        if ($payment->payment_status !== 'paid') {
            abort(
                409,
                'Subscription cannot be created before the payment is paid.'
            );
        }

        if ($payment->order_id !== $order->id) {
            abort(
                409,
                'Payment does not belong to this order.'
            );
        }

        /* تجديد صالون قائم (ترقية/تخفيض): نفس الاشتراك بيتمدّد — ما في صالون جديد. */
        /* تعديل حد (+/− يوزرز…) بعرض من الإدارة: نفس الاشتراك ونفس الانتهاء. */
        if ($order->order_type === 'addon') {
            $admin = auth('admin-api')->id();

            return app(SubscriptionLimitRequestService::class)->applyPaid($order, $payment, $admin !== null ? (int) $admin : null);
        }

        if ($order->order_type === 'renewal') {
            $admin = auth('admin-api')->id();

            return app(SubscriptionChangeService::class)->applyPaidRenewal($order, $payment, $admin !== null ? (int) $admin : null);
        }

        return Subscription::firstOrCreate(
            [
                'order_id' => $order->id,
            ],
            [
                'registration_user_id' =>
                    $order->registration_user_id,

                'payment_id' =>
                    $payment->id,

                'plan_id' =>
                    $order->plan_id,

                'tenant_id' =>
                    null,

                'billing_period' =>
                    $order->billing_period,

                'user_limit' =>
                    $order->user_limit,

                'branch_limit' =>
                    $order->branch_limit,

                'warehouse_limit' =>
                    $order->warehouse_limit,

                'status' =>
                    'pending_activation',

                'starts_at' =>
                    null,

                'expires_at' =>
                    null,

                'last_renewed_at' =>
                    null,

                'created_by_admin_id' =>
                    null,
            ]
        ); //بناخد من ال order الداتا لانه هو يلي معمول اله snapshot مش من ال plan الحالي.
    }
} 