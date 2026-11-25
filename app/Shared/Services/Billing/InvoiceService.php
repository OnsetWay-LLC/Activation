<?php

namespace App\Shared\Services\Billing;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;

class InvoiceService
{
    public function createFromPaidOrder(
        Order $order,
        Payment $payment
    ): Invoice {

        $order->loadMissing([
            'registrationUser',
            'plan',
        ]);

        return Invoice::query()
            ->firstOrCreate(
                [
                    'payment_id' =>
                        $payment->id,
                ],
                [
                    'invoice_number' =>
                        $this->invoiceNumber(
                            $payment->id
                        ),

                    'registration_user_id' =>
                        $order->registration_user_id,

                    'order_id' =>
                        $order->id,

                    /*
                    | withTrashed إلزامي: Plan بيستخدم SoftDeletes، و
                    | $order->plan بترجّع null لأي خطة محذوفة — فـ ->name
                    | بترمي fatal وبترجّع ترانزاكشن الـ verify كاملة،
                    | يعني دفعة استلمناها فعلياً ما بتنحقق أبداً.
                    | وفي PurgeOldDeletedPlans مجدول، فالسيناريو حقيقي.
                    |
                    | والفاتورة وثيقة تاريخية: بتحفظ اسم الخطة وقت الشراء
                    | بدل ما تعتمد على صف حي ممكن ينتغيّر أو ينحذف.
                    */

                    'plan_name' =>
                        $order->plan()
                            ->withTrashed()
                            ->value('name')
                        ?? 'Unknown plan',

                    'billing_period' =>
                        $order->billing_period,

                    'base_amount' =>
                        $order->base_price,

                    'billing_discount_amount' =>
                        $order->billing_discount_amount
                        ?? 0,

                    'additional_discount_amount' =>
                        $order->additional_discount_amount
                        ?? 0,

                    'total_amount' =>
                        $order->final_price,

                    'status' =>
                        'paid',

                    'issued_at' =>
                        now(),

                    'paid_at' =>
                        $payment->paid_at
                        ?? now(),
                ]
            );
    }


    private function invoiceNumber(
        int $paymentId
    ): string {

        return 'INV-'
            . now()->format('Y')
            . '-'
            . str_pad(
                (string) $paymentId,
                6,
                '0',
                STR_PAD_LEFT
            );
    }
}