<?php

namespace App\Shared\Services;

use App\Models\MailSetting;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class MailConfigurationService
{
   public function apply(): ?MailSetting
{
    $settings = MailSetting::query()
        ->where('key', 'default')
        ->where('is_active', true)
        ->first();

    if (! $settings) {
        return null;
    }

    $scheme = match ($settings->encryption) {
        'ssl' => 'smtps',
        default => 'smtp',
    };

    config([
        'mail.default' => 'smtp',

        'mail.mailers.smtp.transport' => 'smtp',
        'mail.mailers.smtp.scheme' => $scheme,
        'mail.mailers.smtp.host' => $settings->host,
        'mail.mailers.smtp.port' => $settings->port,
        'mail.mailers.smtp.username' => $settings->username,
        'mail.mailers.smtp.password' => $settings->password,

        'mail.from.address' => $settings->from_address,
        'mail.from.name' => $settings->from_name,
    ]);

    app('mail.manager')->purge('smtp');

    return $settings;
}

    public function sendTest(
        string $email
    ): void {

        $this->apply();

        Mail::raw(
            'Your Onset Way SMTP configuration is working correctly.',
            function ($message) use ($email) {
                $message
                    ->to($email)
                    ->subject(
                        'Onset Way SMTP Test'
                    );
            }
        );
    }
}