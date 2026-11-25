<?php

namespace App\Portal\Notifications\Activation;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionActivationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $token,
        private readonly CarbonInterface $expiresAt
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
        $activationUrl = route(
            'client.activation.activate',
            [
                'token' => $this->token,
            ]
        );

        return (new MailMessage)
            ->subject('Activate Your Onset Way')
            ->view(
                'emails.activation.subscription-activation',
                [
                    'user' => $notifiable,

                    'activationUrl' => $activationUrl,

                    'expiresAt' => $this->expiresAt,
                ]
            );
    }
}