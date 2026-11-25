<?php

namespace App\Portal\Notifications\Onboarding;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OnboardingPlanReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $continueUrl,
        private readonly \DateTimeInterface $expiresAt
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
        return (new MailMessage)
            ->subject(
                'Your Onset Way Setup Is Waiting'
            )
            ->view(
                'emails.onboarding.plan-reminder',
                [
                    'user' =>
                        $notifiable,

                    'continueUrl' =>
                        $this->continueUrl,

                    'expiresAt' =>
                        $this->expiresAt,
                ]
            );
    }
}