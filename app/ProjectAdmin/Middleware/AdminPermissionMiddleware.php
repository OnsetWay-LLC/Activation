<?php

namespace App\ProjectAdmin\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPermissionMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $admin = auth('admin-api')->user();

        if (
            ! $admin ||
            ! $admin->hasAdminPermission($permission)
        ) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}