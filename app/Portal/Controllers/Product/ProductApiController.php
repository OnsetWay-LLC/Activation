<?php

namespace App\Portal\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\PaymentAccount;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SubscriptionLimitRequest as LimitRequest;
use App\Models\SubscriptionLog;
use App\Models\Tenant;
use App\Shared\Services\Integration\KeepSelection;
use App\Shared\Services\Integration\LicenseService;
use App\Shared\Services\PlanPricingService;
use App\Shared\Services\SubscriptionChangeService;
use App\Shared\Services\SubscriptionLimitRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Product API v1 — المنتج بيسأل/بيطلب نيابة عن مستأجره
|--------------------------------------------------------------------------
|
|   GET  tenants/{tenant}/license                       ترخيص جديد موقّع
|   GET  tenants/{tenant}/subscription?usage[users]=…   الاشتراك + الخطط + الطلب المفتوح
|   POST tenants/{tenant}/renewals                      تجديد/ترقية/تخفيض (+ دفعة)
|   GET  tenants/{tenant}/limit-requests                طلبات تغيير الحدود
|   POST tenants/{tenant}/limit-requests                طلب جديد
|   POST tenants/{tenant}/limit-requests/{id}/accept    قبول العرض (+ دفعة)
|   POST tenants/{tenant}/limit-requests/{id}/decline
|   POST tenants/{tenant}/limit-requests/{id}/cancel
|
| {tenant} = tenant id (UUID) أو code. الإثبات: payment_proof = { name, mime,
| content_base64 } (jpg/png/pdf ≤ 5MB).
|
*/
class ProductApiController extends Controller
{
    private const PROOF_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'];

    public function __construct(
        private readonly LicenseService $licenses,
        private readonly SubscriptionChangeService $changes,
        private readonly SubscriptionLimitRequestService $requests,
        private readonly PlanPricingService $pricing,
    ) {
    }

    public function license(Request $request, string $tenant): JsonResponse
    {
        $model = $this->tenant($request, $tenant);

        return $this->ok(['license' => $this->licenses->issue($model), 'claims' => $this->licenses->claims($model)]);
    }

    public function subscription(Request $request, string $tenant): JsonResponse
    {
        $model = $this->tenant($request, $tenant);
        $tenantId = (string) $model->id;
        $usage = $this->usage($request->input('usage'));
        $subscription = $this->changes->subscriptionFor($tenantId);
        $current = $subscription?->order ? $this->changes->limitsOf($subscription->order) : ['users' => 0, 'branches' => 0, 'warehouses' => 0];
        $open = $this->changes->openRenewal($tenantId);
        $payment = $open?->payments->first();

        $plans = Plan::query()->where('product_id', $model->product_id)->where('is_active', true)->orderBy('id')->get()
            ->map(function (Plan $base) use ($current, $usage, $subscription) {
                $plan = $this->changes->withExtras($base, $subscription);
                $limits = $this->changes->limitsOf($plan);
                $over = [];
                foreach (KeepSelection::KINDS as $kind) {
                    if ($usage !== null && ($usage[$kind] ?? 0) > $limits[$kind]) {
                        $over[$kind] = $usage[$kind] - $limits[$kind];
                    }
                }

                return [
                    'id' => (int) $plan->id, 'name' => $plan->name, 'description' => $plan->description, 'limits' => $limits,
                    'pricing' => $this->pricing->calculateAllPrices($plan),
                    'change_type' => $this->changes->changeType($current, $limits),
                    'current' => $subscription !== null && (int) $subscription->plan_id === (int) $plan->id,
                    'over' => (object) $over,
                ];
            })->values();

        return $this->ok([
            'tenant' => ['id' => $tenantId, 'code' => $model->code, 'name' => $model->business_name, 'status' => $model->status],
            'subscription' => $subscription === null ? null : [
                'id' => (int) $subscription->id, 'status' => $subscription->status, 'billing_period' => $subscription->billing_period,
                'plan' => $subscription->plan ? ['id' => (int) $subscription->plan->id, 'name' => $subscription->plan->name] : null,
                'limits' => $current,
                'extras' => ['users' => (int) $subscription->extra_users, 'branches' => (int) $subscription->extra_branches, 'warehouses' => (int) $subscription->extra_warehouses],
                'starts_at' => $subscription->starts_at?->toIso8601String(), 'expires_at' => $subscription->expires_at?->toIso8601String(),
                'last_renewed_at' => $subscription->last_renewed_at?->toIso8601String(),
                'days_left' => $subscription->expires_at !== null ? (int) floor(now()->diffInDays($subscription->expires_at, false)) : null,
                'pending' => $subscription->pendingOrder === null ? null : [
                    'plan' => ['id' => (int) $subscription->pendingOrder->plan_id, 'name' => $subscription->pendingOrder->plan?->name],
                    'limits' => $this->changes->limitsOf($subscription->pendingOrder),
                    'effective_at' => $subscription->pending_effective_at?->toIso8601String(),
                    'keep' => $subscription->pendingOrder->keep_selection,
                ],
            ],
            'plans' => $plans,
            'open_renewal' => $open === null ? null : [
                'id' => (int) $open->id, 'plan' => ['id' => (int) $open->plan_id, 'name' => $open->plan?->name], 'billing_period' => $open->billing_period,
                'change_type' => $open->change_type, 'final_price' => (string) $open->final_price, 'created_at' => $open->created_at?->toIso8601String(),
                'payment' => $payment === null ? null : [
                    'status' => $payment->payment_status, 'method' => $payment->payment_method, 'amount' => (string) $payment->amount,
                    'reference' => $payment->transaction_reference, 'rejection_reason' => $payment->rejection_reason ?? null,
                ],
            ],
            'payment_accounts' => $this->paymentAccounts(),
            'history' => $subscription === null ? [] : SubscriptionLog::query()->where('subscription_id', $subscription->id)->orderByDesc('id')->limit(50)->get()
                ->map(fn (SubscriptionLog $l) => [
                    'id' => (int) $l->id, 'action' => $l->action_type,
                    'previous_limits' => $l->previous_limits, 'new_limits' => $l->new_limits,
                    'effective_at' => $l->effective_at?->toIso8601String(), 'new_expires_at' => $l->new_expires_at?->toIso8601String(),
                    'amount' => $l->amount !== null ? (string) $l->amount : null, 'at' => $l->created_at?->toIso8601String(),
                ])->all(),
        ]);
    }

    public function renew(Request $request, string $tenant): JsonResponse
    {
        $model = $this->tenant($request, $tenant);
        $data = $request->validate([
            'plan_id' => ['required', 'integer'],
            'billing_period' => ['required', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'cliq'])],
            'transaction_reference' => [Rule::requiredIf(fn () => in_array($request->input('payment_method'), ['bank_transfer', 'cliq'], true)), 'nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'usage' => ['nullable', 'array'],
            'keep' => ['nullable', 'array'],
            ...$this->proofRules(),
        ]);

        $plan = Plan::query()->where('product_id', $model->product_id)->where('is_active', true)->find((int) $data['plan_id']);

        if ($plan === null) {
            throw ValidationException::withMessages(['plan_id' => 'This plan is not available.']);
        }

        $subscription = $this->changes->subscriptionFor((string) $model->id);
        $current = $subscription?->order ? $this->changes->limitsOf($subscription->order) : null;
        $target = $this->changes->limitsOf($this->changes->withExtras($plan, $subscription));
        $keep = $current !== null && $this->changes->changeType($current, $target) === SubscriptionChangeService::DOWNGRADE
            ? KeepSelection::validate($target, $data['keep'] ?? null, $this->usage($data['usage'] ?? null))
            : null;

        $order = $this->changes->createRenewal($model, $plan, $data['billing_period'], $keep, [
            'payment_method' => $data['payment_method'],
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ], $this->proof($data));

        return response()->json(['success' => true, 'data' => [
            'order_id' => (int) $order->id, 'change_type' => $order->change_type, 'final_price' => (string) $order->final_price, 'status' => $order->status,
        ]], 201);
    }

    public function limitRequests(Request $request, string $tenant): JsonResponse
    {
        $model = $this->tenant($request, $tenant);
        $tenantId = (string) $model->id;
        $subscription = $this->changes->subscriptionFor($tenantId);
        $order = $subscription?->order;

        return $this->ok([
            'limits' => $order ? $this->changes->limitsOf($order) : ['users' => 0, 'branches' => 0, 'warehouses' => 0],
            'unit_prices' => $order ? ['users' => (string) $order->price_per_user, 'branches' => (string) $order->price_per_branch, 'warehouses' => (string) $order->price_per_warehouse] : null,
            'expires_at' => $subscription?->expires_at?->toIso8601String(),
            'blocker' => $this->requests->blocker($tenantId, $subscription),
            'requests' => $this->requests->forTenant($tenantId)->map(fn (LimitRequest $r) => $this->requests->present($r))->values(),
            'payment_accounts' => $this->paymentAccounts(),
        ]);
    }

    public function storeLimitRequest(Request $request, string $tenant): JsonResponse
    {
        $model = $this->tenant($request, $tenant);
        $data = $request->validate([
            'resource' => ['required', Rule::in(array_keys(LimitRequest::RESOURCES))],
            'direction' => ['required', Rule::in([LimitRequest::INCREASE, LimitRequest::DECREASE])],
            'quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
            'usage' => ['nullable', 'array'],
            'keep' => ['nullable', 'array'],
            'requested_by' => ['nullable', 'array'],
            'requested_by.id' => ['nullable'],
            'requested_by.name' => ['nullable', 'string', 'max:150'],
            'requested_by.email' => ['nullable', 'string', 'max:190'],
        ]);
        $data['keep'] = $request->has('keep') ? (array) $request->input('keep', []) : null;
        $data['usage'] = $this->usage($data['usage'] ?? null);

        $created = $this->requests->create($model, $data, (array) ($data['requested_by'] ?? []));

        return response()->json(['success' => true, 'data' => $this->requests->present($created)], 201);
    }

    public function acceptLimitRequest(Request $request, string $tenant, int $requestId): JsonResponse
    {
        $model = $this->tenant($request, $tenant);
        $target = LimitRequest::query()->where('tenant_id', (string) $model->id)->findOrFail($requestId);
        $needsPayment = $target->price !== null && bccomp((string) $target->price, '0', 2) > 0;
        $data = $request->validate([
            'payment_method' => [Rule::requiredIf($needsPayment), 'nullable', Rule::in(['cash', 'bank_transfer', 'cliq'])],
            'transaction_reference' => [Rule::requiredIf(fn () => $needsPayment && in_array($request->input('payment_method'), ['bank_transfer', 'cliq'], true)), 'nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:1000'],
            ...$this->proofRules(),
        ]);

        $done = $this->requests->accept($model, $requestId, [
            'payment_method' => $data['payment_method'] ?? null,
            'transaction_reference' => $data['transaction_reference'] ?? null,
            'notes' => $data['notes'] ?? null,
        ], $this->proof($data));

        return $this->ok($this->requests->present($done));
    }

    public function declineLimitRequest(Request $request, string $tenant, int $requestId): JsonResponse
    {
        return $this->ok($this->requests->present($this->requests->decline((string) $this->tenant($request, $tenant)->id, $requestId)));
    }

    public function cancelLimitRequest(Request $request, string $tenant, int $requestId): JsonResponse
    {
        return $this->ok($this->requests->present($this->requests->cancel((string) $this->tenant($request, $tenant)->id, $requestId)));
    }

    /* المفتاح العام — عام (بدون توقيع) لتسهيل إعداد المنتجات. */
    public function publicKey(): \Illuminate\Http\Response
    {
        return response($this->licenses->publicKey(), 200, ['Content-Type' => 'application/x-pem-file']);
    }

    private function tenant(Request $request, string $key): Tenant
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');

        $tenant = Tenant::query()->where('product_id', $product->id)
            ->where(fn ($q) => $q->where('id', $key)->orWhere('code', $key))
            ->first();

        abort_if($tenant === null, 404, 'Tenant not found for this product.');

        return $tenant;
    }

    /** @return array<string,int>|null */
    private function usage(mixed $usage): ?array
    {
        if (! is_array($usage)) {
            return null;
        }

        return collect(KeepSelection::KINDS)->mapWithKeys(fn ($k) => [$k => max(0, (int) ($usage[$k] ?? 0))])->all();
    }

    private function proofRules(): array
    {
        return [
            'payment_proof' => ['nullable', 'array'],
            'payment_proof.name' => ['required_with:payment_proof', 'string', 'max:190'],
            'payment_proof.mime' => ['required_with:payment_proof', Rule::in(array_keys(self::PROOF_MIMES))],
            'payment_proof.content_base64' => ['required_with:payment_proof', 'string', 'max:7000000'],
        ];
    }

    /* الإثبات base64 ← ملف مؤقت بنفس شكل الرفع العادي (نفس الخدمات بتستعمله). */
    private function proof(array $data): ?UploadedFile
    {
        $proof = $data['payment_proof'] ?? null;

        if (! is_array($proof)) {
            return null;
        }

        $raw = base64_decode((string) $proof['content_base64'], true);

        if ($raw === false || strlen($raw) === 0 || strlen($raw) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['payment_proof' => 'The payment proof must be a valid file of at most 5 MB.']);
        }

        $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($raw);

        if (! isset(self::PROOF_MIMES[$detected])) {
            throw ValidationException::withMessages(['payment_proof' => 'The payment proof must be a JPG, PNG or PDF file.']);
        }

        $path = tempnam(sys_get_temp_dir(), 'proof');
        file_put_contents($path, $raw);

        return new UploadedFile($path, basename((string) $proof['name']) ?: ('proof.' . self::PROOF_MIMES[$detected]), $detected, null, true);
    }

    private function paymentAccounts(): array
    {
        return PaymentAccount::query()->visibleToClient()->get()
            ->map(fn ($a) => collect($a->toArray())->except(['created_at', 'updated_at', 'deleted_at'])->all())->values()->all();
    }

    private function ok(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data]);
    }
}
