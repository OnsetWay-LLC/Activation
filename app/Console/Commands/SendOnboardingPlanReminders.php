<?php

namespace App\Console\Commands;

use App\Models\RegistrationUser;
use App\Portal\Notifications\Onboarding\OnboardingPlanReminderNotification;
use Illuminate\Console\Command;

class SendOnboardingPlanReminders extends Command
{
    protected $signature =
        'onboarding:send-plan-reminders';

    protected $description =
        'Send onboarding reminders to verified users who have not completed payment.';


    public function handle(): int
    {
        RegistrationUser::query()

            ->whereNotNull(
                'email_verified_at'
            )

            ->whereNull(
                'onboarding_reminder_sent_at'
            )

            ->where(
                'created_at',
                '<=',
                now()->subDays(4)
            )

            ->where(
                'onboarding_expires_at',
                '>',
                now()
            )

            /*
            |--------------------------------------------------------------------------
            | No Subscription
            |--------------------------------------------------------------------------
            */

            ->whereDoesntHave(
                'subscriptions'
            )


            /*
            |--------------------------------------------------------------------------
            | No Paid Order
            |--------------------------------------------------------------------------
            */

            ->whereDoesntHave(
                'orders',
                function ($query) {

                    $query->where(
                        'status',
                        'paid'
                    );
                }
            )


            /*
            |--------------------------------------------------------------------------
            | No Payment currently pending or paid
            |--------------------------------------------------------------------------
            |
            | pending:
            | ممكن يكون Cash / Bank / CliQ تحت المراجعة.
            |
            | paid:
            | ما بنبعت Reminder حتى لو صار inconsistency بالOrder.
            |
            */

            ->whereDoesntHave(
                'orders.payments',
                function ($query) {

                    $query->whereIn(
                        'payment_status',
                        [
                            'pending',
                            'paid',
                        ]
                    );
                }
            )


            ->orderBy('id')

            ->chunkById(
                100,
                function ($users) {

                    foreach ($users as $user) {

                        $continueUrl =
                            rtrim(
                                config(
                                    'app.client_app_url'
                                ),
                                '/'
                            )
                            .
                            '/continue-setup';


                        $user->notify(
                            new OnboardingPlanReminderNotification(
                                $continueUrl,
                                $user->onboarding_expires_at
                            )
                        );


                        /*
                        |--------------------------------------------------------------------------
                        | Mark reminder queued
                        |--------------------------------------------------------------------------
                        */

                        $user->update([
                            'onboarding_reminder_sent_at' =>
                                now(),
                        ]);
                    }
                }
            );


        $this->info(
            'Onboarding plan reminders processed.'
        );


        return self::SUCCESS;
    }
}