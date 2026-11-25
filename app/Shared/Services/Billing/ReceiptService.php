<?php

namespace App\Shared\Services\Billing;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentReceipt;

class ReceiptService
{
    public function createFromPayment(
        Order $order,
        Payment $payment,
        Invoice $invoice
    ): PaymentReceipt {

        return PaymentReceipt::query()
            ->firstOrCreate(
                [
                    'payment_id' =>
                        $payment->id,
                ],
                [
                    'receipt_number' =>
                        $this->receiptNumber(
                            $payment->id
                        ),

                    'registration_user_id' =>
                        $order->registration_user_id,

                    'order_id' =>
                        $order->id,

                    'invoice_id' =>
                        $invoice->id,

                    'amount' =>
                        $payment->amount,

                    'payment_method' =>
                        $payment->payment_method,

                    'transaction_reference' =>
                        $payment->transaction_reference,

                    'issued_at' =>
                        now(),
                ]
            );
    }


    private function receiptNumber(
        int $paymentId
    ): string {

        return 'RCP-'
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