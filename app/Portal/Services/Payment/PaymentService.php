<?php

namespace App\Portal\Services\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RegistrationUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function create(
        RegistrationUser $registrationUser,
        int $orderId,
        array $data,
        ?UploadedFile $paymentProof = null
    ): Payment {

        /*
        |--------------------------------------------------------------------------
        | Get Client Order
        |--------------------------------------------------------------------------
        |
        | مهم:
        | ما بنعمل Order::findOrFail فقط.
        |
        | لازم نتأكد Order ملك لنفس Client الموجود بالـJWT.
        |
        */

        $order = Order::query()
            ->where(
                'registration_user_id',
                $registrationUser->id
            )
            ->findOrFail($orderId);


        /*
        |--------------------------------------------------------------------------
        | Order Status
        |--------------------------------------------------------------------------
        */

        if ($order->status === 'paid') {
            abort(
                409,
                'This order has already been paid.'
            );
        }

        if ($order->status !== 'pending_payment') {
            abort(
                409,
                'This order is not available for payment.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Already Paid Payment
        |--------------------------------------------------------------------------
        */

        $alreadyPaid = $order
            ->payments()
            ->where('payment_status', 'paid')
            ->exists();

        if ($alreadyPaid) {
            abort(
                409,
                'This order already has a successful payment.'
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Payment Proof
        |--------------------------------------------------------------------------
        */

        $paymentProofPath = null;

        if ($paymentProof) {
            $paymentProofPath =
                $paymentProof->store(
                    'payment-proofs',
                    'public'
                );
        }


        /*
        |--------------------------------------------------------------------------
        | Create Payment
        |--------------------------------------------------------------------------
        */

        return DB::transaction(
            function () use (
                $order,
                $data,
                $paymentProofPath
            ) {

                $payment = Payment::create([

                    'order_id' =>
                        $order->id,

                    'payment_method' =>
                        $data['payment_method'],

                    /*
                    |--------------------------------------------------------------------------
                    | Always Backend Controlled
                    |--------------------------------------------------------------------------
                    */

                    'payment_status' =>
                        'pending',

                    'amount' =>
                        $order->final_price,


                    /*
                    |--------------------------------------------------------------------------
                    | Manual Payment Data
                    |--------------------------------------------------------------------------
                    */

                    'transaction_reference' =>
                        $data['transaction_reference'] ?? null,

                    'payment_proof' =>
                        $paymentProofPath,

                    'notes' =>
                        $data['notes'] ?? null,


                    /*
                    |--------------------------------------------------------------------------
                    | Gateway
                    |--------------------------------------------------------------------------
                    |
                    | Visa gateway integration لاحقاً هو اللي يعبّي هذا.
                    |
                    */

                    'gateway_transaction_id' =>
                        null,


                    /*
                    |--------------------------------------------------------------------------
                    | Payment Confirmation
                    |--------------------------------------------------------------------------
                    */

                    'paid_at' =>
                        null,

                    'verified_by' =>
                        null,

                    'verified_at' =>
                        null,
                ]);

                return $payment;
            }
        );
    }
}