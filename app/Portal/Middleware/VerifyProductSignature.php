<?php

namespace App\Portal\Middleware;

use App\Models\Product;
use App\Shared\Services\Integration\ProductSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
|--------------------------------------------------------------------------
| Product API — طلبات المنتجات لخدمة التفعيل (server-to-server)
|--------------------------------------------------------------------------
|
|   X-Activation-Product:   كود المنتج
|   X-Activation-Timestamp: unix seconds
|   X-Activation-Signature: sha256=hex(hmac_sha256(webhook_secret, "{ts}.{rawBody}"))
|
| الجسم JSON دايماً (الإثبات base64 جوّا الـJSON) لأن التوقيع على الجسم الخام.
| المنتج بيقدر يوصل لمستأجريه بس (التحقق بالـcontroller).
|
*/
class VerifyProductSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = (string) $request->header('X-Activation-Product', '');
        $product = $code === '' ? null : Product::query()->where('code', $code)->where('is_active', true)->first();

        if ($product === null || ! ProductSignature::verify(
            (string) $product->webhook_secret,
            $request->header(ProductSignature::HEADER_TIMESTAMP),
            $request->header(ProductSignature::HEADER_SIGNATURE),
            (string) $request->getContent()
        )) {
            return response()->json(['success' => false, 'message' => 'Invalid product signature.'], 401);
        }

        $request->attributes->set('product', $product);

        return $next($request);
    }
}
