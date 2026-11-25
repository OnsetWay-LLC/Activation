<?php

namespace App\Portal\Notifications\Billing;

use App\Models\PaymentReceipt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/*
| نفس تعليل InvoiceIssuedNotification: id مش موديل، و afterCommit()
| لأن النداء بيصير جوّه ترانزاكشن الـ verify.
*/

class ReceiptIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $receiptId
    ) {
        $this->afterCommit();
    }


    public function via(object $notifiable): array
    {
        return [
            'mail',
        ];
    }


    public function toMail(object $notifiable): MailMessage
    {
        $receipt = PaymentReceipt::query()
            ->with('invoice')
            ->findOrFail(
                $this->receiptId
            );


        return (new MailMessage)
            ->subject(
                'Receipt ' . $receipt->receipt_number . ' — Onset Way'
            )
            ->view(
                'emails.billing.receipt',
                [
                    'user' => $notifiable,
                    'receipt' => $receipt,
                ]
            );
    }
}
