<?php

namespace App\Portal\Services\Status;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Quote;
use App\Models\RegistrationUser;
use App\Models\Subscription;

/*
|--------------------------------------------------------------------------
| Onboarding Status
|--------------------------------------------------------------------------
|
| وين صار العميل في الرحلة:
|
|   الخطة → طلب أو عرض سعر → دفع → تحقّق → تفعيل → صالون
|
| المرحلة بتتحسب **هون** مش في الواجهة. القواعد موزّعة على خمس
| جداول (orders · payments · quotes · subscriptions · activations)
| وكل واحد بحالاته، وإعادة بنائها في الواجهة بتعني نسختين من نفس
| المنطق بتنجرفوا عن بعض.
|
| وبلا هالنقطة الواجهة ما عندها أي طريقة تعرف الفرق بين "ما دفع
| بعد" و"دفعته تحت المراجعة" — ما في GET للطلبات ولا للاشتراكات.
|
*/
class OnboardingStatusService
{
    /** المراحل بالترتيب — الواجهة بتعرض شاشة لكل وحدة. */
    public const STAGES = [
        'choose_plan',        // ما في طلب ولا عرض سعر
        'quote_pending',      // طلب عرض سعر وبيستنى فريق المبيعات
        'awaiting_payment',   // في طلب، ما في دفعة
        'payment_review',     // دفعة مسجّلة وبتستنى تحقّق الأدمن
        'payment_rejected',   // الأدمن رفض الدفعة
        'awaiting_activation',// انتحقّق الدفع، ولسا ما انولّد رابط تفعيل
        'activation_sent',    // الرابط انبعت وما انضغط
        'activating',         // التزويد شغّال
        'activation_failed',  // التزويد فشل
        'ready',              // الصالون جاهز
    ];

    public function for(RegistrationUser $user): array
    {
        $subscription = Subscription::query()
            ->with(['activation', 'tenant', 'plan'])
            ->where('registration_user_id', $user->id)
            ->latest('id')
            ->first();

        $order = Order::query()
            ->with('plan')
            ->where('registration_user_id', $user->id)
            ->latest('id')
            ->first();

        $payment = $order
            ? Payment::query()->where('order_id', $order->id)->latest('id')->first()
            : null;

        $quote = Quote::query()
            ->where('registration_user_id', $user->id)
            ->latest('id')
            ->first();

        return [
            'stage' => $this->resolveStage($order, $payment, $quote, $subscription),

            'order' => $order ? [
                'id' => $order->id,
                'status' => $order->status,
                'billing_period' => $order->billing_period,
                'final_price' => $order->final_price,
                'plan_name' => $order->plan?->name,
            ] : null,

            'payment' => $payment ? [
                'id' => $payment->id,
                'status' => $payment->payment_status,
                'method' => $payment->payment_method,
                'amount' => $payment->amount,
                'rejection_reason' => $payment->rejection_reason,
            ] : null,

            'quote' => $quote ? [
                'id' => $quote->id,
                'status' => $quote->status,
            ] : null,

            'subscription' => $subscription ? [
                'id' => $subscription->id,
                'status' => $subscription->status,
                'plan_name' => $subscription->plan?->name,
                'expires_at' => $subscription->expires_at,
            ] : null,

            /*
            | جاهز = التفعيل كمل والمنتج جهّز المستأجر؛ الواجهة بتعرض
            | زر «ادخل على المنتج» (app_url) بدل التبديل لتوكن المستأجر.
            */
            'ready' =>
                $subscription?->status === 'active'
                && $subscription->activation?->status === 'completed'
                && $subscription->tenant?->status === 'active',

            'product' => ($product = $user->product) === null ? null : [
                'code' => $product->code,
                'name' => $product->name,
                'app_url' => $product->app_url,
            ],

            'tenant' => $subscription?->tenant === null ? null : [
                'code' => $subscription->tenant->code,
                'name' => $subscription->tenant->business_name,
            ],
        ];
    }

    private function resolveStage(
        ?Order $order,
        ?Payment $payment,
        ?Quote $quote,
        ?Subscription $subscription
    ): string {
        /*
        | الترتيب من الآخر للأول: أبعد نقطة وصلها العميل هي مرحلته،
        | حتى لو ضلّت آثار من خطوات أقدم (طلب قديم مثلاً).
        */
        if ($subscription) {
            $activation = $subscription->activation;
            $tenant = $subscription->tenant;

            if (
                $subscription->status === 'active'
                && $activation?->status === 'completed'
                && $tenant?->status === 'active'
            ) {
                return 'ready';
            }

            if ($activation) {
                return match ($activation->status) {
                    'completed' => 'activating', // اكتمل بس المستأجر لسا مش active
                    'processing' => 'activating',
                    'failed' => 'activation_failed',
                    default => 'activation_sent',
                };
            }

            return 'awaiting_activation';
        }

        if ($payment) {
            return match ($payment->payment_status) {
                'rejected' => 'payment_rejected',
                'paid' => 'awaiting_activation',
                default => 'payment_review',
            };
        }

        if ($order && $order->status === 'pending_payment') {
            return 'awaiting_payment';
        }

        if ($quote && in_array($quote->status, ['pending', 'approved'], true)) {
            return 'quote_pending';
        }

        return 'choose_plan';
    }
}
