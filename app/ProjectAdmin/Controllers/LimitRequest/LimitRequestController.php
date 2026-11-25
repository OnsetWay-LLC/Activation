<?php

namespace App\ProjectAdmin\Controllers\LimitRequest;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionLimitRequest as LimitRequest;
use App\Shared\Services\SubscriptionLimitRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/*
|--------------------------------------------------------------------------
| لوحة صاحب المشروع: طلبات تعديل حدود الاشتراك
|--------------------------------------------------------------------------
|
| GET    /limit-requests            (quotes.view)   فلترة بالحالة/المورد/البحث
| GET    /limit-requests/{id}       (quotes.view)
| PATCH  /limit-requests/{id}/quote (quotes.update) السعر + أيام الصلاحية + ملاحظة
| PATCH  /limit-requests/{id}/reject(quotes.reject) السبب
|
| بعد ما يقبل الصالون ويدفع، الدفعة بتظهر بشاشة المدفوعات — تحققها بيطبّق الحد.
|
*/
class LimitRequestController extends Controller
{
    public function __construct(
        private readonly SubscriptionLimitRequestService $requests
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_merge(LimitRequest::STATUSES, ['open']))],
            'resource' => ['nullable', Rule::in(array_keys(LimitRequest::RESOURCES))],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = LimitRequest::query()->with(['tenant', 'subscription.plan', 'subscription.order'])
            ->when(($filters['status'] ?? null) === 'open', fn ($q) => $q->whereIn('status', LimitRequest::OPEN))
            ->when(isset($filters['status']) && $filters['status'] !== 'open', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['resource'] ?? null, fn ($q, $r) => $q->where('resource', $r))
            ->when($filters['search'] ?? null, function ($q, $s) {
                $like = '%' . mb_strtolower($s) . '%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(tenant_id) LIKE ?', [$like])->orWhereRaw('LOWER(requested_by_email) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(requested_by_name) LIKE ?', [$like])
                    ->orWhereHas('tenant', fn ($t) => $t->whereRaw('LOWER(name) LIKE ?', [$like])));
            })
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'awaiting_payment' THEN 1 WHEN 'quoted' THEN 2 ELSE 3 END")
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 20));

        return response()->json([
            'success' => true,
            'data' => collect($page->items())->map(fn (LimitRequest $r) => $this->requests->present($r, true))->values(),
            'meta' => [
                'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(),
                'counts' => LimitRequest::query()->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status'),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok($this->requests->present(LimitRequest::query()->findOrFail($id), true));
    }

    public function quote(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'valid_days' => ['nullable', 'integer', 'min:1', 'max:60'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->ok($this->requests->present($this->requests->quote($id, (int) auth('admin-api')->id(), $data), true));
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']]);

        return $this->ok($this->requests->present($this->requests->reject($id, (int) auth('admin-api')->id(), $data['reason']), true));
    }

    private function ok(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data]);
    }
}
