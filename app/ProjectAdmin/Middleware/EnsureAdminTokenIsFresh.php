<?php

namespace App\ProjectAdmin\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTokenIsFresh
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = auth('admin-api')->user();

        if (! $admin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if ($admin->password_changed_at) {

            $issuedAt = auth('admin-api')
                ->payload()
                ->get('iat');

            if (
                $issuedAt &&
                $issuedAt < $admin->password_changed_at->timestamp
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your session has expired. Please login again.',
                    'code' => 'TOKEN_INVALIDATED',
                ], 401);
            }
        }

        return $next($request);
    }
}