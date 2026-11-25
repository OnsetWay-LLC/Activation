<?php

namespace App\Portal\Notifications\Registration;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerifyRegistrationEmailNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $token
    ) {
        // لا تشغل الـJob إلا بعد نجاح DB transaction
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $verificationUrl = route(
            'client.email.verify',
            ['token' => $this->token]
        );

        return (new MailMessage)
            ->subject('Verify your email address')
            ->view('emails.registration.verify-email', [
                'verificationUrl' => $verificationUrl,
                'userName' => $notifiable->name,
                'email' => $notifiable->email,
            ]);
    }
}