<?php

namespace App\Shared\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RegistrationUser;
use App\Models\Subscription;
use App\Models\SubscriptionLog;
use App\Models\Tenant;
use App\Portal\Services\Order\OrderService;
use App\Portal\Services\Payment\PaymentService;
use App\Shared\Services\Integration\WebhookDispatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/*
|--------------------------------------------------------------------------
| تجديد الاشتراك مع ترقية/تخفيض الخطة
|--------------------------------------------------------------------------
|
| الاشتراك واحد لكل صالون (subscriptions.tenant_id فريد) — التجديد بيعدّل
| نفس الصف وما بيعمل صالون جديد. الحدود السارية من subscription.order.
|
|   الطلب      من شاشة الاشتراك بالصالون (صاحبة الصالون): خطة + فترة + دفع
|              (نفس طرق الدفع والتحقق اليدوي من الإدارة). change_type:
|              same · upgrade · downgrade (أي حد أقل = تخفيض).
|   التخفيض   لازم اختيار اللي بيضل فعّال (keep_selection) ضمن الحدود الجديدة.
|   التحقق     (الإدارة) ← applyPaidRenewal:
|              الانتهاء الجديد = max(الآن، الانتهاء الحالي) + الفترة.
|              ترقية/نفس الخطة ← الحدود فوراً.
|              تخفيض والاشتراك ساري ← بيستنّى آخر الفترة المدفوعة
|              (pending_order_id + pending_effective_at) — applyDueChanges
|              (كل ساعة) بيطبّقه وبيوقف الزايد. منتهي ← فوراً.
|   السجل     subscription_logs لكل خطوة.
|
*/
class SubscriptionChangeService
{
    public const SAME = 'same';
    public const UPGRADE = 'upgrade';
    public const DOWNGRADE = 'downgrade';

    public function __construct(
        private readonly OrderService $orders,
        private readonly WebhookDispatcher $webhooks
    ) {
    }

    /** اشتراك الصالون (واحد). */
    public function subscriptionFor(string $tenantId): ?Subscription
    {
        return Subscription::query()->with(['order', 'plan', 'pendingOrder.plan'])->where('tenant_id', $tenantId)->latest('id')->first();
    }

    /** @return array{users:int, branches:int, warehouses:int} */
    public function limitsOf(Order|Plan $source): array
    {
        return ['users' => (int) $source->user_limit, 'branches' => (int) $source->branch_limit, 'warehouses' => (int) $source->warehouse_limit];
    }

    /**
     * الخطة + فروق الاشتراك (طلبات تعديل الحدود): نسخة بالحدود المعدّلة وبنفس
     * أسعار الوحدات ← التسعير التلقائي بيحسب الفروق مع الخطة.
     */
    public function withExtras(Plan $plan, ?Subscription $subscription): Plan
    {
        if ($subscription === null || ((int) $subscription->extra_users === 0 && (int) $subscription->extra_branches === 0 && (int) $subscription->extra_warehouses === 0)) {
            return $plan;
        }
        $copy = $plan->replicate();
        $copy->setAttribute('id', $plan->id);
        $copy->user_limit = max(1, (int) $plan->user_limit + (int) $subscription->extra_users);
        $copy->branch_limit = max(1, (int) $plan->branch_limit + (int) $subscription->extra_branches);
        $copy->warehouse_limit = max(0, (int) $plan->warehouse_limit + (int) $subscription->extra_warehouses);

        return $copy;
    }

    /** أي حد أقل = تخفيض (لازم إيقاف) · كله ≥ وواحد أعلى = ترقية · غير هيك نفسها. */
    public function changeType(array $current, array $next): string
    {
        $lower = false;
        $higher = false;

        foreach (['users', 'branches', 'warehouses'] as $k) {
            $lower = $lower || $next[$k] < $current[$k];
            $higher = $higher || $next[$k] > $current[$k];
        }

        return $lower ? self::DOWNGRADE : ($higher ? self::UPGRADE : self::SAME);
    }

    /*
    |--------------------------------------------------------------------------
    | الطلب (من الصالون)
    |--------------------------------------------------------------------------
    */

    /** طلب تجديد بانتظار دفع/تحقق لهالصالون. */
    public function openRenewal(string $tenantId): ?Order
    {
        return Order::query()->with(['plan', 'payments' => fn ($q) => $q->latest('id')])
            ->where('tenant_id', $tenantId)->where('order_type', 'renewal')->where('status', 'pending_payment')->latest('id')->first();
    }

    /**
     * طلب تجديد + دفعته (بانتظار تحقق الإدارة). $keep للتخفيض — متحقَّق منه
     * عند المنتج قبل ما يوصل هون (Product API بيتحقق من العدد بس).
     */
    public function createRenewal(Tenant $tenant, Plan $plan, string $billingPeriod, ?array $keep, array $payment, ?UploadedFile $proof): Order
    {
        $subscription = $this->subscriptionFor((string) $tenant->id);

        if ($subscription === null || ! in_array($subscription->status, ['active', 'expired'], true) || $subscription->order === null) {
            throw ValidationException::withMessages(['subscription' => 'This tenant has no subscription to renew.']);
        }

        $owner = RegistrationUser::query()->find($tenant->owner_registration_user_id);

        if ($owner === null) {
            throw ValidationException::withMessages(['subscription' => 'The owner account could not be found.']);
        }

        /*
        | قفل صف الاشتراك + الطلب والدفعة بمعاملة وحدة (2026-11-18): ضغطتين
        | ورا بعض كانوا بيعملوا طلبين تجديد بدفعتين بانتظار التحقق — ولو الإدارة
        | تحققت من الاتنين بينمدّ الاشتراك مرتين. ولو حفظ الدفعة فشل الطلب ما بيضل معلّق.
        */
        return DB::connection(config('database.default'))->transaction(function () use ($tenant, $plan, $billingPeriod, $keep, $payment, $proof, $subscription, $owner) {
            Subscription::query()->whereKey($subscription->id)->lockForUpdate()->first(['id']);

            return $this->createRenewalLocked($tenant, $plan, $billingPeriod, $keep, $payment, $proof, $subscription, $owner);
        });
    }

    private function createRenewalLocked(Tenant $tenant, Plan $plan, string $billingPeriod, ?array $keep, array $payment, ?UploadedFile $proof, Subscription $subscription, RegistrationUser $owner): Order
    {
        $open = $this->openRenewal((string) $tenant->id);

        if ($open !== null) {
            if ($open->payments->contains(fn (Payment $p) => $p->payment_status === 'pending')) {
                throw ValidationException::withMessages(['plan_id' => 'A renewal payment is waiting for verification — wait for it or contact us.']);
            }

            /* طلب قديم بلا دفعة (أو دفعته انرفضت) ← بينلغى ومكانه الجديد. */
            $open->update(['status' => 'cancelled']);
        }

        /* تعديل حد دفعته بانتظار التحقق ← بعده (عشان الحدود ما تتلخبط). الدفعة المرفوضة ما بتمنع. */
        if (app(SubscriptionLimitRequestService::class)->hasPaymentUnderReview((string) $tenant->id)) {
            throw ValidationException::withMessages(['plan_id' => 'A limit-change payment is waiting for verification — renew after it.']);
        }

        /* فروق الحدود (طلبات تعديل سابقة) بتضل مع التجديد وبتتسعّر بسعر الوحدة. */
        $plan = $this->withExtras($plan, $subscription);
        $change = $this->changeType($this->limitsOf($subscription->order), $this->limitsOf($plan));

        $order = Order::query()->create($this->orders->snapshot($plan, $billingPeriod) + [
            'registration_user_id' => $owner->id,
            'order_type' => 'renewal',
            'tenant_id' => $tenant->id,
            'change_type' => $change,
            'previous_plan_id' => $subscription->plan_id,
            'keep_selection' => $change === self::DOWNGRADE ? $keep : null,
            'status' => 'pending_payment',
        ]);

        app(PaymentService::class)->create($owner, (int) $order->id, $payment, $proof);

        return $order->fresh(['plan', 'payments']);
    }

    /*
    |--------------------------------------------------------------------------
    | التحقق من الدفع (الإدارة)
    |--------------------------------------------------------------------------
    */

    /** بينادى من تحقق الإدارة (جوّا معاملتها) — الإيقاف بعد الـcommit. */
    public function applyPaidRenewal(Order $order, Payment $payment, ?int $adminId = null): Subscription
    {
        $subscription = Subscription::query()->with('order')->where('tenant_id', $order->tenant_id)->lockForUpdate()->latest('id')->first();

        if ($subscription === null) {
            abort(409, 'The tenant of this renewal has no subscription.');
        }

        $previous = $subscription->order ? $this->limitsOf($subscription->order) : null;
        $fromPlan = $subscription->plan_id;
        $oldExpires = $subscription->expires_at;
        $base = $oldExpires !== null && $oldExpires->isFuture() ? $oldExpires : now();
        $newExpires = $this->addPeriod($base, (string) $order->billing_period);
        $running = $subscription->status === 'active' && $oldExpires !== null && $oldExpires->isFuture();
        $log = [
            'subscription_id' => $subscription->id, 'tenant_id' => $order->tenant_id, 'order_id' => $order->id, 'payment_id' => $payment->id,
            'from_plan_id' => $fromPlan, 'to_plan_id' => $order->plan_id, 'previous_limits' => $previous, 'new_limits' => $this->limitsOf($order),
            'previous_expires_at' => $oldExpires, 'new_expires_at' => $newExpires,
            'duration_value' => match ($order->billing_period) { 'quarterly' => 3, 'yearly' => 12, default => 1 }, 'duration_unit' => 'month',
            'amount' => $payment->amount, 'payment_method' => $payment->payment_method, 'reference_number' => $payment->transaction_reference,
            'performed_by_admin_id' => $adminId,
        ];

        /* تخفيض والاشتراك ساري: الحدود الحالية مدفوعة لآخر الفترة ← بيستنّى. */
        if ($order->change_type === self::DOWNGRADE && $running) {
            $subscription->update([
                'pending_order_id' => $order->id, 'pending_effective_at' => $oldExpires,
                'expires_at' => $newExpires, 'last_renewed_at' => now(),
            ]);
            SubscriptionLog::query()->create($log + ['action_type' => 'downgrade_scheduled', 'effective_at' => $oldExpires]);
            $this->notifyProduct((string) $order->tenant_id, 'subscription.downgrade_scheduled', [
                'limits' => $this->limitsOf($order), 'keep' => $order->keep_selection,
                'effective_at' => $oldExpires?->toIso8601String(), 'expires_at' => $newExpires->toIso8601String(),
            ]);

            return $subscription->fresh();
        }

        $subscription->update([
            'order_id' => $order->id, 'payment_id' => $payment->id, 'plan_id' => $order->plan_id, 'billing_period' => $order->billing_period,
            'user_limit' => $order->user_limit, 'branch_limit' => $order->branch_limit, 'warehouse_limit' => $order->warehouse_limit,
            'status' => 'active', 'expires_at' => $newExpires, 'last_renewed_at' => now(),
            /* أي تغيير مدفوع أحدث بيلغي تخفيض كان مستنّي. */
            'pending_order_id' => null, 'pending_effective_at' => null,
        ]);

        $action = match ($order->change_type) { self::UPGRADE => 'upgraded', self::DOWNGRADE => 'downgraded', default => 'renewed' };
        $row = SubscriptionLog::query()->create($log + ['action_type' => $action, 'effective_at' => now()]);

        if ($order->change_type === self::DOWNGRADE) {
            $tenantId = (string) $order->tenant_id;
            DB::afterCommit(fn () => $this->enforceFor($tenantId, $order->fresh(), $row->id));
        } else {
            $this->notifyProduct((string) $order->tenant_id, 'subscription.renewed', [
                'change_type' => $order->change_type, 'limits' => $this->limitsOf($order), 'expires_at' => $newExpires->toIso8601String(),
            ]);
        }

        return $subscription->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | التخفيضات المستحقة (كل ساعة)
    |--------------------------------------------------------------------------
    */

    public function applyDueChanges(): int
    {
        $applied = 0;

        foreach (Subscription::query()->whereNotNull('pending_order_id')->where('pending_effective_at', '<=', now())->pluck('id') as $id) {
            try {
                [$tenantId, $order, $logId] = DB::transaction(function () use ($id) {
                    $subscription = Subscription::query()->with('order')->lockForUpdate()->find($id);
                    $order = $subscription?->pending_order_id ? Order::query()->find($subscription->pending_order_id) : null;

                    if ($subscription === null || $order === null || $subscription->pending_effective_at === null || $subscription->pending_effective_at->isFuture()) {
                        return [null, null, null];
                    }

                    $previous = $subscription->order ? $this->limitsOf($subscription->order) : null;
                    $from = $subscription->plan_id;
                    $subscription->update([
                        'order_id' => $order->id, 'payment_id' => $order->payments()->where('payment_status', 'paid')->latest('id')->value('id') ?? $subscription->payment_id,
                        'plan_id' => $order->plan_id, 'billing_period' => $order->billing_period,
                        'user_limit' => $order->user_limit, 'branch_limit' => $order->branch_limit, 'warehouse_limit' => $order->warehouse_limit,
                        'pending_order_id' => null, 'pending_effective_at' => null,
                    ]);
                    $log = SubscriptionLog::query()->create([
                        'subscription_id' => $subscription->id, 'tenant_id' => $subscription->tenant_id, 'order_id' => $order->id,
                        'action_type' => 'downgraded', 'from_plan_id' => $from, 'to_plan_id' => $order->plan_id,
                        'previous_limits' => $previous, 'new_limits' => $this->limitsOf($order), 'effective_at' => now(),
                        'new_expires_at' => $subscription->expires_at,
                    ]);

                    return [(string) $subscription->tenant_id, $order, $log->id];
                });

                if ($tenantId !== null) {
                    $this->enforceFor($tenantId, $order, $logId);
                    $applied++;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $applied;
    }

    /*
    |--------------------------------------------------------------------------
    | تطبيق الحدود الجديدة — عند المنتج
    |--------------------------------------------------------------------------
    |
    | خدمة التفعيل ما بتلمس بيانات المنتج: بتبعتله subscription.changed فيه
    | الحدود الجديدة + keep (اللي اختاره العميل يضل فعّال)، والمنتج بيوقف
    | الزايد عنده. الترخيص المرفق بالحدث فيه الحدود الجديدة كمان.
    |
    */

    /** @return array<string, mixed> */
    public function enforceFor(string $tenantId, Order $order, ?int $logId = null): array
    {
        $tenant = Tenant::query()->find($tenantId);

        if ($tenant === null) {
            return [];
        }

        $data = ['reason' => 'downgrade', 'limits' => $this->limitsOf($order), 'keep' => $order->keep_selection, 'log_id' => $logId];
        $this->webhooks->dispatch($tenant, 'subscription.changed', $data);

        return $data;
    }

    /* حدث للمنتج بعد ما المعاملة تثبت. */
    private function notifyProduct(string $tenantId, string $event, array $data): void
    {
        DB::afterCommit(function () use ($tenantId, $event, $data) {
            $tenant = Tenant::query()->find($tenantId);

            if ($tenant !== null) {
                $this->webhooks->dispatch($tenant, $event, $data);
            }
        });
    }

    private function addPeriod(Carbon $from, string $period): Carbon
    {
        return match ($period) {
            'monthly' => $from->copy()->addMonthNoOverflow(),
            'quarterly' => $from->copy()->addMonthsNoOverflow(3),
            'yearly' => $from->copy()->addYearNoOverflow(),
            default => throw new \RuntimeException('Unsupported billing period.'),
        };
    }
}
