<?php

namespace App\Portal\Notifications\Billing;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/*
|--------------------------------------------------------------------------
| Invoice Issued
|--------------------------------------------------------------------------
|
| بناخد الـ id مش الموديل — نفس نمط QuoteApprovedNotification. السبب إن
| الـ job بينحفظ في Redis، فتمرير الموديل بينسخ صفّه كامل في الـ payload.
|
| afterCommit() إلزامي: الإشعار بينندى جوّه ترانزاكشن الـ verify. بدونه
| الـ job بينزل الطابور فوراً وممكن worker يلقطه قبل الـ COMMIT فما يلاقي
| صف الفاتورة — وأسوأ، لو رجعت الترانزاكشن بنكون بعتنا للزبون فاتورة عن
| دفعة لسه pending.
|
*/

class InvoiceIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $invoiceId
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
        $invoice = Invoice::query()
            ->findOrFail(
                $this->invoiceId
            );


        return (new MailMessage)
            ->subject(
                'Invoice ' . $invoice->invoice_number . ' — Onset Way'
            )
            ->view(
                'emails.billing.invoice',
                [
                    'user' => $notifiable,
                    'invoice' => $invoice,
                ]
            );
    }
}
