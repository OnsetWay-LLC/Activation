<?php

namespace App\ProjectAdmin\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;

class SetupStatusController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'setup_required' => ! AdminUser::where('role_key', 'super_admin')->exists(),
        ]);
    }
}