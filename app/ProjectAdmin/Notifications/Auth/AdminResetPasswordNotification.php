<?php

namespace App\ProjectAdmin\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class AdminResetPasswordNotification extends Notification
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
            (string) config('project_admin.reset_password_url'),
            '/'
        );

        /*
        | فشل صريح أحسن من إيميل فيه رابط مكسور: بدون الإعداد كان
        | الرابط يصير "?token=..." نسبي وما بيفتح إشي.
        */
        if ($base === '') {
            throw new \RuntimeException(
                'ADMIN_RESET_PASSWORD_URL is not configured.'
            );
        }

        $resetUrl = $base
            . '?token=' . urlencode($this->token)
            . '&email=' . urlencode($this->email);

        return (new MailMessage)
            ->subject('Reset Your Password')
            ->view(
                'emails.auth.admin-reset-password',
                [
                    'user' => $notifiable,
                    'resetUrl' => $resetUrl,

                    // نفس المصدر اللي بيحسب expires_at في الخدمة
                    'expiresInMinutes' =>
                        config('project_admin.reset_password_ttl'),
                ]
            );
    }
}