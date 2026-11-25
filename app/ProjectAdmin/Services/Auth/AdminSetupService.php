<?php

namespace App\ProjectAdmin\Services\Auth;

use App\Models\AdminUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminSetupService
{
    public function createSuperAdmin(array $data): AdminUser
    {
        if (AdminUser::where('role_key', 'super_admin')->exists()) {
            throw ValidationException::withMessages([
                'setup' => 'Super admin account already exists.',
            ]);
        }

        $setupKey = config('app.admin_initial_setup_key');

        if (
            empty($setupKey) ||
            ! hash_equals($setupKey, $data['setup_key'])
        ) {
            throw ValidationException::withMessages([
                'setup_key' => 'Invalid setup key.',
            ]);
        }

        return DB::transaction(function () use ($data) {
            return AdminUser::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'role_key' => 'super_admin',
                'status' => 'active',
            ]);
        });
    }
}