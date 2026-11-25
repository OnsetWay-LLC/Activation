<?php

namespace App\Portal\Controllers\Activation;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionActivation;
use App\Jobs\ProvisionTenantJob;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ActivationController extends Controller
{
    public function activate(
        string $token
    ): View {

        $tokenHash = hash(
            'sha256',
            $token
        );

        $result = DB::transaction(
            function () use (
                $tokenHash
            ) {

                $activation =
                    SubscriptionActivation::query()
                        ->where(
                            'token_hash',
                            $tokenHash
                        )
                        ->lockForUpdate()
                        ->first();


                if (! $activation) {
                    return 'invalid';
                }


                if (
                    $activation->status
                    === 'completed'
                ) {
                    return 'completed';
                }


                if (
                    $activation->status
                    === 'processing'
                ) {
                    return 'processing';
                }


                // الحالات النهائية قبل فحص الصلاحية:
                // تفعيل فشل يبقى "failed" حتى لو مرّ تاريخ انتهائه.
                if (
                    $activation->status
                    === 'failed'
                ) {
                    return 'failed';
                }


                if (
                    ! $activation->expires_at
                    || $activation
                        ->expires_at
                        ->isPast()
                ) {
                    return 'expired';
                }


                $activation->update([
                    'status' =>
                        'processing',

                    'used_at' =>
                        now(),
                ]);
                ProvisionTenantJob::dispatch(
    $activation->id
)->afterCommit();


return 'processing';

            
            }
        );

return view(
    'emails.activation.status',
    [
        'status' =>
            $result,

        'token' =>
            $token,
    ]
);
    }

  public function retry(
    string $token
) {
    $tokenHash = hash(
        'sha256',
        $token
    );

    DB::transaction(
        function () use (
            $tokenHash
        ) {

            $activation =
                SubscriptionActivation::query()
                    ->where(
                        'token_hash',
                        $tokenHash
                    )
                    ->lockForUpdate()
                    ->first();


            if (! $activation) {
                abort(
                    404,
                    'Invalid activation link.'
                );
            }


            if (
                $activation->status
                === 'completed'
            ) {
                return;
            }


            if (
                $activation->status
                === 'processing'
            ) {
                return;
            }


            if (
                $activation->status
                !== 'failed'
            ) {
                abort(
                    409,
                    'Activation cannot be retried.'
                );
            }


            $activation->update([
                'status' =>
                    'processing',

                'failure_reason' =>
                    null,

                'completed_at' =>
                    null,
            ]);


            ProvisionTenantJob::dispatch(
                $activation->id
            )->afterCommit();
        }
    );


    return redirect()->route(
        'client.activation.activate',
        [
            'token' => $token,
        ]
    );
}

}