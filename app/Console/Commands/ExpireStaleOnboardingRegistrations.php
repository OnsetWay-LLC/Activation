<?php

namespace App\Console\Commands;

use App\Models\RegistrationUser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireStaleOnboardingRegistrations extends Command
{
    protected $signature =
        'onboarding:expire-stale';

    protected $description =
        'Expire stale onboarding registrations that never completed payment.';


    public function handle(): int
    {
        RegistrationUser::query()

            ->whereNotNull(
                'email_verified_at'
            )

            ->whereNotNull(
                'onboarding_expires_at'
            )

            ->where(
                'onboarding_expires_at',
                '<=',
                now()
            )


            /*
            |--------------------------------------------------------------------------
            | Never expire subscribed users
            |--------------------------------------------------------------------------
            */

            ->whereDoesntHave(
                'subscriptions'
            )


            /*
            |--------------------------------------------------------------------------
            | Never expire paid orders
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
            | Never expire payment waiting for verification
            |--------------------------------------------------------------------------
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

                        DB::transaction(
                            function () use ($user) {

                                $user->update([
                                    'status' =>
                                        'expired',
                                ]);


                                /*
                                |--------------------------------------------------------------------------
                                | Soft Delete
                                |--------------------------------------------------------------------------
                                */

                                $user->delete();
                            }
                        );
                    }
                }
            );


        $this->info(
            'Stale onboarding registrations expired.'
        );


        return self::SUCCESS;
    }
}