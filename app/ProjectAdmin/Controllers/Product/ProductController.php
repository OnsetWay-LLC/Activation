<?php

namespace App\ProjectAdmin\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WebhookDelivery;
use App\ProjectAdmin\Services\Product\ProductService;
use App\Shared\Services\Integration\LicenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $products)
    {
    }

    public function index(): JsonResponse
    {
        return $this->ok($this->products->all()->map(fn (Product $p) => $this->present($p))->values());
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok($this->present($this->products->find($id)));
    }

    public function store(Request $request): JsonResponse
    {
        [$product, $secret] = $this->products->create($this->validated($request));

        return response()->json(['success' => true, 'message' => 'Product created.', 'data' => $this->present($product) + ['webhook_secret' => $secret]], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return $this->ok($this->present($this->products->update($id, $this->validated($request, $id))));
    }

    public function destroy(int $id): JsonResponse
    {
        $this->products->delete($id);

        return response()->json(['success' => true, 'message' => 'Product deleted.']);
    }

    public function rotateSecret(int $id): JsonResponse
    {
        return $this->ok(['webhook_secret' => $this->products->rotateSecret($id)]);
    }

    public function ping(int $id): JsonResponse
    {
        return $this->ok($this->products->ping($id));
    }

    public function deliveries(Request $request, int $id): JsonResponse
    {
        $page = $this->products->deliveries($id, $request->query('status'));

        return response()->json(['success' => true, 'data' => collect($page->items())->map(fn (WebhookDelivery $d) => [
            'id' => (int) $d->id, 'event' => $d->event, 'status' => $d->status, 'attempts' => (int) $d->attempts,
            'last_status_code' => $d->last_status_code, 'last_error' => $d->last_error,
            'tenant' => $d->tenant ? ['id' => $d->tenant->id, 'code' => $d->tenant->code, 'name' => $d->tenant->business_name] : null,
            'next_attempt_at' => $d->next_attempt_at?->toIso8601String(), 'delivered_at' => $d->delivered_at?->toIso8601String(),
            'created_at' => $d->created_at?->toIso8601String(),
        ])->values(), 'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]]);
    }

    public function retryDelivery(int $id, int $deliveryId): JsonResponse
    {
        $d = $this->products->retryDelivery($id, $deliveryId);

        return $this->ok(['id' => (int) $d->id, 'status' => $d->status, 'attempts' => (int) $d->attempts, 'last_status_code' => $d->last_status_code, 'last_error' => $d->last_error]);
    }

    /* المفتاح العام للترخيص — الأدمن بينسخه لإعدادات المنتج. */
    public function licenseKey(LicenseService $licenses): JsonResponse
    {
        try {
            return $this->ok(['public_key' => $licenses->publicKey(), 'issuer' => config('activation.license.issuer')]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 409);
        }
    }

    private function validated(Request $request, ?int $id = null): array
    {
        $url = ['string', 'max:500', 'url:http,https'];

        return $request->validate([
            'code' => [$id ? 'sometimes' : 'required', 'string', 'max:40', 'regex:/^[a-z][a-z0-9_-]*$/', Rule::unique('products', 'code')->ignore($id)],
            'name' => [$id ? 'sometimes' : 'required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'app_url' => ['nullable', ...$url],
            'provision_url' => [$id ? 'sometimes' : 'required', ...$url],
            'webhook_url' => ['nullable', ...$url],
            'tenant_code_prefix' => ['nullable', 'string', 'max:6', 'regex:/^[A-Za-z0-9]+$/'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
    }

    private function present(Product $p): array
    {
        return [
            'id' => (int) $p->id, 'code' => $p->code, 'name' => $p->name, 'description' => $p->description,
            'app_url' => $p->app_url, 'provision_url' => $p->provision_url, 'webhook_url' => $p->webhook_url,
            'tenant_code_prefix' => $p->codePrefix(), 'is_active' => (bool) $p->is_active,
            'plans_count' => (int) ($p->plans_count ?? 0), 'tenants_count' => (int) ($p->tenants_count ?? 0),
            'created_at' => $p->created_at?->toIso8601String(),
        ];
    }

    private function ok(mixed $data): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $data]);
    }
}
