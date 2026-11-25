<?php

namespace App\Portal\Controllers\Plan;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Portal\Resources\Plan\PlanResource;
use App\Portal\Services\Plan\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/*
| الخطط عامة (قبل الدخول كمان) لكن دايماً لمنتج واحد:
|   ?product=<code>  أو منتج العميل المسجّل (التوكن).
*/
class PlanController extends Controller
{
    public function __construct(private readonly PlanService $planService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return PlanResource::collection($this->planService->getAll($this->productFor($request)->id));
    }

    public function show(int $id): PlanResource
    {
        return new PlanResource($this->planService->getById($id));
    }

    /* معلومات المنتج العامة لموقع التسجيل (الاسم والوصف ورابط الدخول). */
    public function product(string $code): JsonResponse
    {
        $product = Product::query()->where('code', $code)->where('is_active', true)->firstOrFail();

        return response()->json(['success' => true, 'data' => [
            'code' => $product->code, 'name' => $product->name, 'description' => $product->description, 'app_url' => $product->app_url,
        ]]);
    }

    private function productFor(Request $request): Product
    {
        $code = (string) $request->query('product', '');
        $query = Product::query()->where('is_active', true);

        if ($code !== '') {
            return $query->where('code', $code)->firstOrFail();
        }

        $productId = auth('client-api')->user()?->product_id;
        abort_if($productId === null, 422, 'Choose a product (?product=code).');

        return $query->whereKey($productId)->firstOrFail();
    }
}
