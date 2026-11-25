<?php

namespace App\Shared\Services;

use App\Models\Subscription;
use App\Models\SubscriptionActivation;
use App\Portal\Notifications\Activation\SubscriptionActivationNotification;
use Illuminate\Support\Facades\Crypt;

class ActivationService
{
    

    public function generate(
        Subscription $subscription
    ): array {

        if (
            $subscription->status
            !== 'pending_activation'
        ) {
            abort(
                409,
                'Subscription is not waiting for activation.'
            );
        }

        $existingActivation =
            SubscriptionActivation::query()
                ->where(
                    'subscription_id',
                    $subscription->id
                )
                ->first();


        /*
        |--------------------------------------------------------------------------
        | What Blocks A Regeneration
        |--------------------------------------------------------------------------
        |
        | 'processing' — في job شغّال على هذا الاشتراك، توليد توكن جديد
        |                بيكسر الصف من تحته.
        | 'completed'  — الصالون انبنى فعلاً، ما في إشي نعيد تفعيله.
        |
        | 'failed' مقصود إنه مسموح: هو بالضبط مخرج التعافي. الـ reaper
        | بيعلّم التفعيلات العالقة 'failed' عشان الأدمن يقدر يعيد التوليد،
        | وصفحة الحالة بتوعد الزبون "Our team can retry the activation
        | process safely". لو حجبناه بيصير الفشل نهائي بلا أي طريق رجوع.
        |
        */

        if (
            $existingActivation
            && in_array(
                $existingActivation->status,
                [
                    'processing',
                    'completed',
                ],
                true
            )
        ) {
            abort(
                409,
                'This activation cannot be regenerated.'
            );
        }



        $token = bin2hex(
            random_bytes(32)
        );

        $tokenHash = hash(
            'sha256',
            $token
        );

        $expiresAt =
            now()->addDays(7);



        $activation =
            SubscriptionActivation::updateOrCreate(
                [
                    'subscription_id' =>
                        $subscription->id,
                ],
                [
                    'token_hash' =>
                        $tokenHash,

                    'token_encrypted' =>
                        Crypt::encryptString(
                            $token
                        ),

                    'status' =>
                        'pending',

                    'expires_at' =>
                        $expiresAt,

                    'generated_at' =>
                        now(),

                    'sent_at' =>
                        null,

                    'used_at' =>
                        null,

                    'completed_at' =>
                        null,

                    'failure_reason' =>
                        null,
                ]
            );


        $activationUrl = route(
            'client.activation.activate',
            [
                'token' => $token,
            ]
        );


        return [
            'activation' =>
                $activation,

            'activation_url' =>
                $activationUrl,
        ];
    }


    public function send(
        Subscription $subscription
    ): SubscriptionActivation {

        $activation =
            SubscriptionActivation::query()
                ->where(
                    'subscription_id',
                    $subscription->id
                )
                ->firstOrFail();


        if (
            $activation->status
            !== 'pending'
        ) {
            abort(
                409,
                'Activation link is not available for sending.'
            );
        }


        if (
            $activation->expires_at->isPast()
        ) {
            abort(
                409,
                'Activation link has expired. Generate a new link first.'
            );
        }


        if (
            ! $activation->token_encrypted
        ) {
            abort(
                409,
                'Activation token is unavailable. Generate a new link.'
            );
        }



        $token =
            Crypt::decryptString(
                $activation->token_encrypted
            );



        $registrationUser =
            $subscription
                ->registrationUser()
                ->firstOrFail();



        $registrationUser->notify(
            new SubscriptionActivationNotification(
                $token,
                $activation->expires_at
            )
        );


        $activation->update([
            'sent_at' => now(),
        ]);


        return $activation->fresh();
    }

public function resend(
    Subscription $subscription
): SubscriptionActivation {

    if (
        $subscription->status
        !== 'pending_activation'
    ) {
        abort(
            409,
            'Subscription is not waiting for activation.'
        );
    }


    $activation =
        SubscriptionActivation::query()
            ->where(
                'subscription_id',
                $subscription->id
            )
            ->firstOrFail();


    if (
        $activation->status
        !== 'pending'
    ) {
        abort(
            409,
            'Only pending activation links can be resent.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Resend Cooldown
    |--------------------------------------------------------------------------
    */

    if (
        $activation->sent_at
        && $activation->sent_at->gt(
            now()->subMinute()
        )
    ) {
        abort(
            429,
            'Please wait before resending the activation email.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Generate New Token
    |--------------------------------------------------------------------------
    |
    | updateOrCreate() الموجود داخل generate()
    | سيعدل نفس activation row.
    |
    | لذلك:
    | old token → invalid
    | new token → valid
    |
    */

    $this->generate(
        $subscription
    );


    /*
    |--------------------------------------------------------------------------
    | Send New Link
    |--------------------------------------------------------------------------
    */

    return $this->send(
        $subscription
    );
}
    public function getActivationUrl(
        SubscriptionActivation $activation
    ): ?string {

        if (
            ! $activation->token_encrypted
        ) {
            return null;
        }


        try {

            $token =
                Crypt::decryptString(
                    $activation->token_encrypted
                );

        } catch (\Throwable) {

            return null;
        }


        return route(
            'client.activation.activate',
            [
                'token' => $token,
            ]
        );
    }
}