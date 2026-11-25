<?php

namespace App\ProjectAdmin\Services\Auth;

use App\Models\AdminUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminAuthService
{
    public function login(array $data): array
    {
        $admin = AdminUser::where('email', strtolower($data['email']))
            ->first();

        if (
            ! $admin ||
            ! Hash::check($data['password'], $admin->password)
        ) {
            throw ValidationException::withMessages([
                'email' => 'Invalid email or password.',
            ]);
        }

        if ($admin->status !== 'active') {
            throw ValidationException::withMessages([
                'email' => 'This admin account is inactive.',
            ]);
        }

        $token = auth('admin-api')->login($admin);

        $admin->update([
            'last_login_at' => now(),
        ]);

        return [
            'admin' => $admin->fresh(),
            'token' => $token,
        ];
    }
    public function me(): AdminUser
{
    return auth('admin-api')->user();
}

public function refresh(): string
{
    return auth('admin-api')->refresh();
}

public function logout(): void
{
    auth('admin-api')->logout();
}

public function changePassword(array $data): void
{
    $admin = auth('admin-api')->user();

    if (! Hash::check($data['current_password'], $admin->password)) {
        throw ValidationException::withMessages([
            'current_password' => 'Current password is incorrect.',
        ]);
    }

    $admin->update([
        'password' => $data['password'],
        'password_changed_at' => now(),
    ]);
}
}