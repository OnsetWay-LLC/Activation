<?php

namespace App\Portal\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ClientResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $token,
        private readonly string $email
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $base = rtrim(
            (string) config('client.reset_password_url'),
            '/'
        );

        /*
        | فشل صريح أحسن من إيميل فيه رابط مكسور: بدون الإعداد كان
        | الرابط يصير "?token=..." نسبي وما بيفتح إشي.
        */
        if ($base === '' || $base === '/reset-password') {
            throw new \RuntimeException(
                'CLIENT_RESET_PASSWORD_URL (or FRONTEND_URL) is not configured.'
            );
        }

        $resetUrl = $base
            . '?token=' . urlencode($this->token)
            . '&email=' . urlencode($this->email);

        return (new MailMessage)
            ->subject('Reset your Onset Way password')
            ->view('emails.auth.client-reset-password', [
                'user' => $notifiable,
                'resetUrl' => $resetUrl,
                'minutes' => (int) config('client.reset_password_ttl'),
            ]);
    }
}
