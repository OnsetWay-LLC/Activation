<?php

namespace App\Portal\Notifications\Quote;

use App\Models\Quote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuoteApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly int $quoteId
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $quote = Quote::query()
            ->with('plan')
            ->findOrFail($this->quoteId);

        return (new MailMessage)
            ->subject('Your Onset Way Quote Is Ready')
            ->view(
                'emails.quotes.approved',
                [
                    'user' => $notifiable,
                    'quote' => $quote,
                ]
            );
    }
}