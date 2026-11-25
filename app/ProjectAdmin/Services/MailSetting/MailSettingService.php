<?php

namespace App\ProjectAdmin\Services\MailSetting;

use App\Models\MailSetting;
use App\Shared\Services\AuditLogService;
use App\Shared\Services\MailConfigurationService;
use Illuminate\Validation\ValidationException;
use Throwable;

class MailSettingService
{
    public function __construct(
        private readonly MailConfigurationService $mailConfigurationService,
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function get(): ?MailSetting
    {
        return MailSetting::query()
            ->with('updatedBy')
            ->where('key', 'default')
            ->first();
    }

    public function update(
        array $data,
        int $adminId
    ): MailSetting {

        $existing = MailSetting::query()
            ->where('key', 'default')
            ->first();

        if (
            ! $existing
            && empty($data['password'])
        ) {
            throw ValidationException::withMessages([
                'password' => [
                    'Password is required when configuring SMTP for the first time.',
                ],
            ]);
        }

        /*
         * إذا الـAdmin ترك password فاضية أثناء update،
         * ما نمسح القديمة.
         */
        if (
            ! array_key_exists('password', $data)
            || blank($data['password'])
        ) {
            unset($data['password']);
        }

        $data['key'] = 'default';
        $data['mailer'] = 'smtp';
        $data['updated_by'] = $adminId;

        /*
         * بعد الـunset فوق، وجود المفتاح يعني
         * إنه الـpassword فعلاً تغيّرت.
         */
        $passwordChanged =
            array_key_exists('password', $data);

        $oldValues =
            $existing
                ? [
                    'host' =>
                        $existing->host,

                    'port' =>
                        $existing->port,

                    'encryption' =>
                        $existing->encryption,

                    'username' =>
                        $existing->username,

                    'from_address' =>
                        $existing->from_address,

                    'from_name' =>
                        $existing->from_name,

                    'is_active' =>
                        $existing->is_active,
                ]
                : null;

        $mailSetting = MailSetting::query()
            ->updateOrCreate(
                [
                    'key' => 'default',
                ],
                $data
            );

        $newValues = [
            'host' =>
                $mailSetting->host,

            'port' =>
                $mailSetting->port,

            'encryption' =>
                $mailSetting->encryption,

            'username' =>
                $mailSetting->username,

            'from_address' =>
                $mailSetting->from_address,

            'from_name' =>
                $mailSetting->from_name,

            'is_active' =>
                $mailSetting->is_active,
        ];

        /*
         * الـSMTP password ما بتنكتب أبداً بالـaudit،
         * بس منسجّل إنها تغيّرت.
         */
        if ($passwordChanged) {

            if ($oldValues !== null) {
                $oldValues['password'] = '[redacted]';
            }

            $newValues['password'] = '[redacted]';
        }

        $this->auditLogService->log(
            actionKey: 'mail_settings.updated',
            entityType: 'mail_setting',
            entityId: $mailSetting->id,
            oldValues: $oldValues,
            newValues: $newValues,
            adminUserId: $adminId
        );

        return $mailSetting->fresh('updatedBy');
    }

    public function test(
        string $email
    ): void {

        $mailSetting = MailSetting::query()
            ->where('key', 'default')
            ->first();

        $succeeded = true;

        try {
            $this->mailConfigurationService
                ->sendTest($email);
        } catch (Throwable $e) {

            report($e);

            $succeeded = false;
        }

        $this->auditLogService->log(
            actionKey: 'mail_settings.tested',
            entityType: 'mail_setting',
            entityId: $mailSetting?->id,
            oldValues: null,
            newValues: [
                'host' =>
                    $mailSetting?->host,

                'port' =>
                    $mailSetting?->port,

                'recipient' =>
                    $email,

                'succeeded' =>
                    $succeeded,
            ]
        );

        if (! $succeeded) {
            throw ValidationException::withMessages([
                'smtp' => [
                    'Unable to send test email using the current SMTP settings.',
                ],
            ]);
        }
    }
}