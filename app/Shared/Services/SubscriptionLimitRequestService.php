<?php

namespace App\Shared\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\RegistrationUser;
use App\Models\Subscription;
use App\Models\SubscriptionLimitRequest as LimitRequest;
use App\Models\SubscriptionLog;
use App\Models\Tenant;
use App\Shared\Services\Integration\KeepSelection;
use App\Shared\Services\Integration\WebhookDispatcher;
use App\Portal\Services\Payment\PaymentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/*
|--------------------------------------------------------------------------
| طلبات تعديل حدود الاشتراك (Upgrade / Downgrade لعدد اليوزرز…)
|--------------------------------------------------------------------------
|
|   الطلب      من الصالون (subscription.manage): مورد + زيادة/تخفيض + عدد
|              (+ ملاحظة · للتخفيض: مين بيضل فعّال). طلب مفتوح واحد بالمرة.
|              ⛔ وفي تخفيض خطة مستنّي أو دفعة تجديد بانتظار التحقق.
|              ← إشعار للإدارة (quotes.view) مع سعر مقترح:
|                العدد × سعر الوحدة بالطلب الحالي × الأشهر الباقية.
|   التسعير    الإدارة (quotes.update): السعر النهائي + صلاحية العرض + ملاحظة
|              ← quoted + إشعار للصالون. أو رفض (quotes.reject) بسبب.
|   القبول     الصالون: سعر > 0 ← طلب «addon» + دفعة (نفس طرق الدفع وتحقق
|              شاشة المدفوعات) ← awaiting_payment. سعر 0 ← ساري فوراً.
|              أو رفض العرض (declined) · أو إلغاء قبل القبول (cancelled).
|   السريان    (تحقق الدفعة ← SubscriptionService ← applyPaid):
|              الحد الجديد = حد الاشتراك وقتها ± العدد، نفس تاريخ الانتهاء ·
|              extra_* بيتعدّل (بيضل مع التجديد) · تخفيض خطة مستنّي بيتعدّل
|              بنفس الفرق · التخفيض بيوقف الزايد حسب الاختيار · سجل.
|
*/
class SubscriptionLimitRequestService
{
    public function __construct(
        private readonly SubscriptionChangeService $changes,
        private readonly WebhookDispatcher $webhooks,
        private readonly AdminNotificationService $adminNotifications
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | من الصالون
    |--------------------------------------------------------------------------
    */

    /*
    | الإدارة لما ترفض دفعة يدوية بتكتبها payment_status = 'failed'
    | (ProjectAdmin PaymentService::reject) — 'rejected' من بيانات قديمة/اختبارات.
    | الاتنين = «الدفعة انرفضت، الصالون بيقدر يدفع من جديد أو يلغي».
    */
    public const REJECTED_PAYMENT = ['failed', 'rejected'];

    public static function paymentRejected(?Payment $payment): bool
    {
        return $payment !== null && in_array($payment->payment_status, self::REJECTED_PAYMENT, true);
    }

    /** آخر دفعة على طلب الـaddon (null = ما في طلب/دفعة). */
    private function lastPayment(?int $orderId): ?Payment
    {
        return $orderId === null ? null : Payment::query()->where('order_id', $orderId)->latest('id')->first();
    }

    public function forTenant(string $tenantId)
    {
        return LimitRequest::query()->where('tenant_id', $tenantId)->latest('id')->limit(30)->get();
    }

    public function open(string $tenantId): ?LimitRequest
    {
        return LimitRequest::query()->where('tenant_id', $tenantId)->whereIn('status', LimitRequest::OPEN)->latest('id')->first();
    }

    /** الاشتراك الساري (لازم يكون فعّال وما انتهى). */
    public function runningSubscription(string $tenantId): Subscription
    {
        $subscription = $this->changes->subscriptionFor($tenantId);

        if ($subscription === null || $subscription->order === null || $subscription->status !== 'active'
            || $subscription->expires_at === null || $subscription->expires_at->isPast()) {
            throw ValidationException::withMessages(['subscription' => 'The subscription is not active — renew it first, then change its limits.']);
        }

        return $subscription;
    }

    /** في دفعة تعديل حد لسا بانتظار تحقق الإدارة؟ (المرفوضة ما بتمنع التجديد). */
    public function hasPaymentUnderReview(string $tenantId): bool
    {
        return LimitRequest::query()->where('tenant_id', $tenantId)->where('status', LimitRequest::AWAITING_PAYMENT)->get(['id', 'order_id'])
            ->contains(fn (LimitRequest $r) => ! self::paymentRejected($this->lastPayment($r->order_id)));
    }

    /** ليش ما بينفع طلب جديد هلأ (null = بينفع). */
    public function blocker(string $tenantId, ?Subscription $subscription): ?string
    {
        if ($subscription === null || $subscription->order === null || $subscription->status !== 'active' || $subscription->expires_at?->isPast()) {
            return 'inactive';
        }
        if ($this->open($tenantId) !== null) {
            return 'open_request';
        }
        if ($subscription->pending_order_id !== null) {
            return 'pending_downgrade';
        }
        $renewal = $this->changes->openRenewal($tenantId);
        if ($renewal !== null && $renewal->payments->contains(fn (Payment $p) => $p->payment_status === 'pending')) {
            return 'renewal_payment';
        }

        return null;
    }

    /**
     * @param  array{resource:string, direction:string, quantity:int, note?:?string, keep?:mixed, usage?:?array}  $data
     * @param  array{id?:mixed, name?:?string, email?:?string}  $actor  المستخدم عند المنتج اللي طلب
     */
    public function create(Tenant $tenant, array $data, array $actor): LimitRequest
    {
        $tenantId = (string) $tenant->id;
        $resource = $data['resource'];
        $meta = LimitRequest::RESOURCES[$resource] ?? null;
        if ($meta === null) {
            throw ValidationException::withMessages(['resource' => 'Choose users, branches or warehouses.']);
        }

        $central = DB::connection(config('database.default'));

        /* قفل صف الاشتراك: ضغطتين ورا بعض ما بيعملوا طلبين مفتوحين. */
        $request = $central->transaction(fn () => $this->createLocked($tenant, $tenantId, $resource, $meta, $data, $actor));
        $decrease = $request->direction === LimitRequest::DECREASE;

        /* الإشعار بعد الـcommit: خطأ DB ممسوك جوّا معاملة بوستجرس بيفشّل الـcommit كله. */
        try {
            $name = $tenant->business_name ?? $tenantId;
            $this->adminNotifications->notifyPermission(
                'quotes.view',
                'subscription_limit_request',
                'Subscription limit request',
                sprintf('%s asks to %s %d %s (%d → %d).', $name, $decrease ? 'remove' : 'add', (int) $request->quantity, $resource, (int) $request->current_limit, (int) $request->requested_limit),
                'subscription_limit_request',
                $request->id,
                ['tenant_id' => $tenantId, 'resource' => $resource, 'direction' => $request->direction, 'quantity' => (int) $request->quantity, 'path' => '/limit-requests?request=' . $request->id]
            );
        } catch (Throwable $e) {
            report($e);
        }

        return $request;
    }

    private function createLocked(Tenant $tenant, string $tenantId, string $resource, array $meta, array $data, array $actor): LimitRequest
    {
        Subscription::query()->where('tenant_id', $tenantId)->lockForUpdate()->get(['id']);
        $subscription = $this->runningSubscription($tenantId);
        $blocker = $this->blocker($tenantId, $subscription);
        if ($blocker !== null) {
            throw ValidationException::withMessages(['request' => match ($blocker) {
                'open_request' => 'There is already an open request — wait for it, or cancel it first.',
                'pending_downgrade' => 'A plan downgrade is scheduled — change the limits after it takes effect.',
                'renewal_payment' => 'A renewal payment is waiting for verification — wait for it first.',
                default => 'The subscription is not active.',
            }]);
        }

        $quantity = (int) $data['quantity'];
        $current = $this->changes->limitsOf($subscription->order)[$resource];
        $decrease = $data['direction'] === LimitRequest::DECREASE;
        $next = $decrease ? $current - $quantity : $current + $quantity;

        if ($decrease && $next < $meta['min']) {
            throw ValidationException::withMessages(['quantity' => "The limit cannot go below {$meta['min']} (now {$current})."]);
        }

        /* التخفيض تحت الاستعمال الحالي ← لازم اختيار مين بيضل (زي تخفيض الخطة). */
        $keep = null;
        if ($decrease) {
            $target = $this->changes->limitsOf($subscription->order);
            $target[$resource] = $next;
            $usage = is_array($data['usage'] ?? null) ? [$resource => (int) ($data['usage'][$resource] ?? 0)] : null;
            $chosen = KeepSelection::validate($target, isset($data['keep'][$resource]) ? [$resource => $data['keep'][$resource]] : null, $usage);
            $keep = $chosen !== null && isset($chosen[$resource]) ? [$resource => $chosen[$resource]] : null;
        }

        $request = LimitRequest::query()->create([
            'tenant_id' => $tenantId, 'subscription_id' => $subscription->id, 'registration_user_id' => $tenant->owner_registration_user_id,
            'requested_by_user_id' => isset($actor['id']) && ctype_digit((string) $actor['id']) ? (int) $actor['id'] : null,
            'requested_by_name' => isset($actor['name']) ? mb_substr((string) $actor['name'], 0, 150) : null,
            'requested_by_email' => isset($actor['email']) ? mb_substr((string) $actor['email'], 0, 190) : null,
            'resource' => $resource, 'direction' => $data['direction'], 'quantity' => $quantity,
            'current_limit' => $current, 'requested_limit' => $next,
            'note' => isset($data['note']) && trim((string) $data['note']) !== '' ? mb_substr(trim((string) $data['note']), 0, 1000) : null,
            'keep_selection' => $keep,
            'status' => LimitRequest::PENDING,
            'suggested_price' => $decrease ? '0.00' : $this->suggestedPrice($subscription, $resource, $quantity),
        ]);

        return $request;
    }

    /** العدد × سعر الوحدة بالطلب الساري × الأشهر الباقية (لأقرب يوم). */
    public function suggestedPrice(Subscription $subscription, string $resource, int $quantity): string
    {
        $unit = (string) ($subscription->order->{LimitRequest::RESOURCES[$resource]['price']} ?? '0');
        $days = max(0, (int) ceil(now()->diffInSeconds($subscription->expires_at, false) / 86400));
        $months = bcdiv((string) $days, '30', 6);
        $raw = bcmul(bcmul($unit, (string) $quantity, 6), $months, 6);

        return bcadd($raw, '0.005', 2);
    }

    public function cancel(string $tenantId, int $id): LimitRequest
    {
        return DB::connection(config('database.default'))->transaction(function () use ($tenantId, $id) {
            $request = LimitRequest::query()->where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($id);
            /* دفعته انرفضت ← الصالون بيقدر يلغيه بدل ما يضل عالق (ويمنع التجديد). */
            $rejectedPayment = $request->status === LimitRequest::AWAITING_PAYMENT && self::paymentRejected($this->lastPayment($request->order_id));
            if (! in_array($request->status, [LimitRequest::PENDING, LimitRequest::QUOTED], true) && ! $rejectedPayment) {
                throw ValidationException::withMessages(['request' => 'Only a pending or quoted request (or one whose payment was rejected) can be cancelled.']);
            }
            if ($rejectedPayment) {
                Order::query()->whereKey($request->order_id)->where('status', 'pending_payment')->update(['status' => 'cancelled']);
            }
            $request->update(['status' => LimitRequest::CANCELLED, 'responded_at' => now()]);

            return $request;
        });
    }

    public function decline(string $tenantId, int $id): LimitRequest
    {
        return DB::connection(config('database.default'))->transaction(function () use ($tenantId, $id) {
            $request = LimitRequest::query()->where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($id);
            if ($request->status !== LimitRequest::QUOTED) {
                throw ValidationException::withMessages(['request' => 'Only a quoted request can be declined.']);
            }
            $request->update(['status' => LimitRequest::DECLINED, 'responded_at' => now()]);

            return $request;
        });
    }

    /**
     * قبول العرض: سعر > 0 ← طلب addon + دفعة بانتظار تحقق الإدارة · 0 ← ساري فوراً.
     */
    public function accept(Tenant $tenant, int $id, array $payment, ?UploadedFile $proof): LimitRequest
    {
        $tenantId = (string) $tenant->id;
        $central = DB::connection(config('database.default'));

        /* الدفعة انرفضت من الإدارة ← دفعة جديدة على نفس الطلب. */
        $retry = LimitRequest::query()->where('tenant_id', $tenantId)->find($id);
        if ($retry !== null && $retry->status === LimitRequest::AWAITING_PAYMENT && $retry->order_id !== null) {
            $last = $this->lastPayment((int) $retry->order_id);
            if ($last !== null && ! self::paymentRejected($last)) {
                throw ValidationException::withMessages(['request' => 'The payment is waiting for verification.']);
            }
            $owner = RegistrationUser::query()->findOrFail($tenant->owner_registration_user_id);
            app(PaymentService::class)->create($owner, (int) $retry->order_id, $payment, $proof);

            return $retry->fresh();
        }

        [$request, $order, $free] = $central->transaction(function () use ($tenant, $tenantId, $id) {
            $request = LimitRequest::query()->where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($id);
            if ($request->status !== LimitRequest::QUOTED) {
                throw ValidationException::withMessages(['request' => 'This request has no offer to accept.']);
            }
            if ($request->valid_until !== null && $request->valid_until->isPast()) {
                $request->update(['status' => LimitRequest::EXPIRED]);

                return [null, null, null]; // يُحفظ الانتهاء ثم نرفض خارج المعاملة
            }

            $subscription = $this->runningSubscription($tenantId);
            if ($subscription->pending_order_id !== null) {
                throw ValidationException::withMessages(['request' => 'A plan downgrade is scheduled — accept after it takes effect.']);
            }

            $owner = RegistrationUser::query()->find($tenant->owner_registration_user_id);
            if ($owner === null) {
                throw ValidationException::withMessages(['request' => 'The owner account could not be found.']);
            }

            $price = (string) $request->price;
            $free = bccomp($price, '0', 2) <= 0;
            $order = Order::query()->create($this->addonSnapshot($subscription, $request) + [
                'registration_user_id' => $owner->id,
                'status' => $free ? 'paid' : 'pending_payment',
            ]);
            $request->update(['order_id' => $order->id, 'responded_at' => now(), 'status' => LimitRequest::AWAITING_PAYMENT]);

            return [$request, $order, $free];
        });
        if ($request === null) {
            throw ValidationException::withMessages(['request' => 'The offer has expired — send a new request.']);
        }

        if ($free) {
            $central->transaction(fn () => $this->applyPaid($order->fresh(), null, null));

            return $request->fresh();
        }

        try {
            $owner = RegistrationUser::query()->findOrFail($tenant->owner_registration_user_id);
            app(PaymentService::class)->create($owner, (int) $order->id, $payment, $proof);
        } catch (Throwable $e) {
            /* الدفعة ما انحفظت ← العرض بيرجع متاح. */
            $order->update(['status' => 'cancelled']);
            $request->update(['status' => LimitRequest::QUOTED, 'order_id' => null, 'responded_at' => null]);

            throw $e;
        }

        try {
            $this->adminNotifications->notifyPermission(
                'payments.view', 'subscription_limit_payment', 'Limit change payment',
                sprintf('%s paid %s for %s %d %s — verify the payment.', $tenant->name ?? $tenantId, $request->price, $request->direction === LimitRequest::DECREASE ? '−' : '+', $request->quantity, $request->resource),
                'subscription_limit_request', $request->id, ['path' => '/payments']
            );
        } catch (Throwable $e) {
            report($e);
        }

        return $request->fresh();
    }

    /** لقطة طلب addon: نفس الطلب الساري، الحد ± العدد، السعر = سعر العرض (بلا خصم فترة). */
    private function addonSnapshot(Subscription $subscription, LimitRequest $request): array
    {
        $current = $subscription->order;
        $meta = LimitRequest::RESOURCES[$request->resource];
        $limits = $this->changes->limitsOf($current);
        $limits[$request->resource] = max($meta['min'], $limits[$request->resource] + $request->delta());
        $price = bcadd((string) $request->price, '0', 2);

        return [
            'plan_id' => $subscription->plan_id,
            'order_type' => 'addon',
            'tenant_id' => $request->tenant_id,
            'change_type' => $request->direction === LimitRequest::DECREASE ? SubscriptionChangeService::DOWNGRADE : SubscriptionChangeService::UPGRADE,
            'previous_plan_id' => $subscription->plan_id,
            'keep_selection' => $request->keep_selection,
            'user_limit' => $limits['users'], 'branch_limit' => $limits['branches'], 'warehouse_limit' => $limits['warehouses'],
            'price_per_user' => $current->price_per_user, 'price_per_branch' => $current->price_per_branch, 'price_per_warehouse' => $current->price_per_warehouse,
            'billing_period' => $subscription->billing_period ?? $current->billing_period,
            'base_price' => $price, 'billing_discount_percent' => '0', 'billing_discount_amount' => '0.00',
            'price_after_billing_discount' => $price,
            'additional_discount_type' => null, 'additional_discount_value' => null, 'additional_discount_amount' => '0.00',
            'final_price' => $price,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | السريان (بعد تحقق الدفعة، أو فوراً لو مجاني) — جوّا معاملة المركزي
    |--------------------------------------------------------------------------
    */

    public function applyPaid(Order $order, ?Payment $payment, ?int $adminId): Subscription
    {
        $request = LimitRequest::query()->where('order_id', $order->id)->lockForUpdate()->first();
        $subscription = Subscription::query()->with(['order', 'pendingOrder'])->where('tenant_id', $order->tenant_id)->lockForUpdate()->latest('id')->first();

        if ($request === null || $subscription === null || $subscription->order === null) {
            abort(409, 'The limit request of this order could not be found.');
        }
        if ($request->status === LimitRequest::APPLIED) {
            return $subscription;
        }

        $meta = LimitRequest::RESOURCES[$request->resource];
        $previous = $this->changes->limitsOf($subscription->order);
        /* الحد من الاشتراك وقت السريان (لو تغيّر بتجديد بالنص) ± العدد. */
        $next = $previous;
        $next[$request->resource] = max($meta['min'], $previous[$request->resource] + $request->delta());
        $delta = $next[$request->resource] - $previous[$request->resource];

        $order->update(['user_limit' => $next['users'], 'branch_limit' => $next['branches'], 'warehouse_limit' => $next['warehouses']]);

        $subscription->update([
            'order_id' => $order->id,
            'payment_id' => $payment?->id ?? $subscription->payment_id,
            'user_limit' => $next['users'], 'branch_limit' => $next['branches'], 'warehouse_limit' => $next['warehouses'],
            $meta['extra'] => (int) $subscription->{$meta['extra']} + $delta,
        ]);

        /* تخفيض خطة مستنّي (اتسجّل قبل): نفس الفرق عشان ما يضيع لما يصير ساري. */
        if ($subscription->pendingOrder !== null && $delta !== 0) {
            $pending = $subscription->pendingOrder;
            $pending->update([$meta['column'] => max($meta['min'], (int) $pending->{$meta['column']} + $delta)]);
        }

        $log = SubscriptionLog::query()->create([
            'subscription_id' => $subscription->id, 'tenant_id' => $subscription->tenant_id, 'order_id' => $order->id, 'payment_id' => $payment?->id,
            'action_type' => $delta < 0 ? 'limits_decreased' : 'limits_increased',
            'from_plan_id' => $subscription->plan_id, 'to_plan_id' => $subscription->plan_id,
            'previous_limits' => $previous, 'new_limits' => $next, 'effective_at' => now(),
            'previous_expires_at' => $subscription->expires_at, 'new_expires_at' => $subscription->expires_at,
            'amount' => $payment?->amount ?? $order->final_price, 'payment_method' => $payment?->payment_method, 'reference_number' => $payment?->transaction_reference,
            'performed_by_admin_id' => $adminId,
            'notes' => sprintf('%s%d %s (request #%d)', $delta < 0 ? '−' : '+', abs($delta), $request->resource, $request->id),
        ]);

        $request->update(['status' => LimitRequest::APPLIED, 'applied_at' => now(), 'requested_limit' => $next[$request->resource]]);

        $tenantId = (string) $subscription->tenant_id;
        $requestId = (int) $request->id;
        $fresh = $order->fresh();
        DB::afterCommit(function () use ($delta, $tenantId, $fresh, $log, $requestId) {
            if ($delta < 0) {
                $this->changes->enforceFor($tenantId, $fresh, $log->id);
            }
            $this->notifyTenant($tenantId, $requestId, 'applied');
        });

        return $subscription->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | الإدارة
    |--------------------------------------------------------------------------
    */

    public function quote(int $id, int $adminId, array $data): LimitRequest
    {
        $request = DB::connection(config('database.default'))->transaction(function () use ($id, $adminId, $data) {
            $request = LimitRequest::query()->lockForUpdate()->findOrFail($id);
            if (! in_array($request->status, [LimitRequest::PENDING, LimitRequest::QUOTED], true)) {
                throw ValidationException::withMessages(['request' => 'Only a pending request (or a quote not accepted yet) can be priced.']);
            }
            $request->update([
                'price' => bcadd((string) $data['price'], '0', 2),
                'valid_until' => now()->addDays((int) ($data['valid_days'] ?? 7))->endOfDay(),
                'admin_note' => isset($data['admin_note']) && trim((string) $data['admin_note']) !== '' ? mb_substr(trim((string) $data['admin_note']), 0, 1000) : null,
                'quoted_by' => $adminId, 'quoted_at' => now(), 'status' => LimitRequest::QUOTED,
            ]);

            return $request;
        });
        $this->notifyTenant((string) $request->tenant_id, (int) $request->id, 'quoted');

        return $request->fresh();
    }

    public function reject(int $id, int $adminId, string $reason): LimitRequest
    {
        $request = DB::connection(config('database.default'))->transaction(function () use ($id, $adminId, $reason) {
            $request = LimitRequest::query()->lockForUpdate()->findOrFail($id);
            if (! in_array($request->status, [LimitRequest::PENDING, LimitRequest::QUOTED], true)) {
                throw ValidationException::withMessages(['request' => 'Only a pending or quoted request can be rejected.']);
            }
            $request->update(['status' => LimitRequest::REJECTED, 'rejected_by' => $adminId, 'rejected_at' => now(), 'rejection_reason' => mb_substr(trim($reason), 0, 1000)]);

            return $request;
        });
        $this->notifyTenant((string) $request->tenant_id, (int) $request->id, 'rejected');

        return $request->fresh();
    }

    /*
    |--------------------------------------------------------------------------
    | العرض + الإشعار
    |--------------------------------------------------------------------------
    */

    public function present(LimitRequest $r, bool $admin = false): array
    {
        $out = [
            'id' => (int) $r->id, 'resource' => $r->resource, 'direction' => $r->direction, 'quantity' => (int) $r->quantity,
            'current_limit' => (int) $r->current_limit, 'requested_limit' => (int) $r->requested_limit,
            'note' => $r->note, 'status' => $r->status,
            'price' => $r->price !== null ? (string) $r->price : null, 'admin_note' => $r->admin_note,
            'valid_until' => $r->valid_until?->toIso8601String(), 'rejection_reason' => $r->rejection_reason,
            'requested_by' => ['name' => $r->requested_by_name, 'email' => $r->requested_by_email],
            'keep' => $r->keep_selection,
            'created_at' => $r->created_at?->toIso8601String(), 'quoted_at' => $r->quoted_at?->toIso8601String(),
            'responded_at' => $r->responded_at?->toIso8601String(), 'applied_at' => $r->applied_at?->toIso8601String(),
            'payment' => null,
        ];

        if ($r->order_id !== null) {
            $payment = Payment::query()->where('order_id', $r->order_id)->latest('id')->first();
            $out['payment'] = $payment === null ? null : [
                'id' => (int) $payment->id, 'status' => $payment->payment_status, 'method' => $payment->payment_method, 'amount' => (string) $payment->amount,
                'reference' => $payment->transaction_reference, 'rejection_reason' => $payment->rejection_reason ?? null,
            ];
        }

        if ($admin) {
            $tenant = $r->relationLoaded('tenant') ? $r->tenant : Tenant::query()->find($r->tenant_id);
            $subscription = $r->relationLoaded('subscription') ? $r->subscription : Subscription::query()->with(['plan', 'order'])->find($r->subscription_id);
            $out += [
                'suggested_price' => $r->suggested_price !== null ? (string) $r->suggested_price : null,
                'tenant' => ['id' => $r->tenant_id, 'name' => $tenant?->name],
                'owner' => $r->registration_user_id ? RegistrationUser::query()->whereKey($r->registration_user_id)->first(['id', 'name', 'email'])?->only(['id', 'name', 'email']) : null,
                'subscription' => $subscription === null ? null : [
                    'id' => (int) $subscription->id, 'plan' => $subscription->plan?->name, 'status' => $subscription->status,
                    'billing_period' => $subscription->billing_period, 'expires_at' => $subscription->expires_at?->toIso8601String(),
                    'limits' => $subscription->order ? $this->changes->limitsOf($subscription->order) : null,
                    'unit_price' => $subscription->order ? (string) $subscription->order->{LimitRequest::RESOURCES[$r->resource]['price']} : null,
                ],
                'quoted_by' => $r->quoted_by ? \App\Models\AdminUser::query()->whereKey($r->quoted_by)->value('name') : null,
                'rejected_by' => $r->rejected_by ? \App\Models\AdminUser::query()->whereKey($r->rejected_by)->value('name') : null,
                'order_id' => $r->order_id,
            ];
        }

        return $out;
    }

    /* حدث للمنتج (limit_request.updated): العرض/الرفض/التطبيق — المنتج بيعرضه لمستخدميه. */
    public function notifyTenant(string $tenantId, int $requestId, string $event): void
    {
        try {
            $request = LimitRequest::query()->find($requestId);
            $tenant = Tenant::query()->find($tenantId);

            if ($request !== null && $tenant !== null) {
                $this->webhooks->dispatch($tenant, 'limit_request.updated', ['status_event' => $event, 'request' => $this->present($request)]);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
