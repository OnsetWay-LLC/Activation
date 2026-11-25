<?php

namespace App\Portal\Services\Registration;

use App\Models\RegistrationUser;
use App\Portal\Notifications\Registration\VerifyRegistrationEmailNotification;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function create(array $data): RegistrationUser
    {
        return DB::transaction(function () use ($data) {

            $token = bin2hex(random_bytes(32));

            $registrationUser = RegistrationUser::create([
                'product_id' => \App\Models\Product::query()->where('code', $data['product'])->value('id'),
                'name' => trim($data['name']),
                'business_name' => trim($data['business_name']),
                'address' => trim($data['address']),
                'email' => strtolower(trim($data['email'])),
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],

                'email_verification_token_hash' =>
                    hash('sha256', $token),

                'email_verification_expires_at' =>
                    now()->addHours(24),

                'email_verification_sent_at' =>
                    now(),

                'email_verified_at' => null,
                'status' => 'pending_verification',
                'onboarding_expires_at' => now()->addDays(7),
            ]);

            $registrationUser->notify(
                new VerifyRegistrationEmailNotification($token)
            );

            return $registrationUser;
        });
    }

    public function verifyEmail(string $token): string
{
    $tokenHash = hash('sha256', $token);

    $registrationUser = RegistrationUser::query()
        ->where('email_verification_token_hash', $tokenHash)
        ->first();

    // Token غير صحيح نهائياً
    if (! $registrationUser) {
        return 'invalid';
    }

    // تم التحقق سابقاً
    if ($registrationUser->email_verified_at) {
        return 'already_verified';
    }

    // الرابط انتهت صلاحيته
    if (
        ! $registrationUser->email_verification_expires_at ||
        $registrationUser->email_verification_expires_at->isPast()
    ) {
        return 'expired';
    }

    // أول Verification
    $registrationUser->update([
        'email_verified_at' => now(),
        'status' => 'verified',
    ]);

    return 'verified';
}
}