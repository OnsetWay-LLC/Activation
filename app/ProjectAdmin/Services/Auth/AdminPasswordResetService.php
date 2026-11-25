<?php

namespace App\ProjectAdmin\Services\Auth;

use App\Models\AdminPasswordResetToken;
use App\Models\AdminUser;
use Illuminate\Support\Str;
use App\ProjectAdmin\Notifications\Auth\AdminResetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class AdminPasswordResetService
{
    public function createResetToken(string $email): ?string
    {
        $admin = AdminUser::where(
            'email',
            strtolower($email)
        )->first();

        // ما نكشف إذا الإيميل موجود أو لا
        if (! $admin) {
            return null;
        }

        // إلغاء أي Tokens قديمة غير مستخدمة
        AdminPasswordResetToken::where(
            'admin_user_id',
            $admin->id
        )
            ->whereNull('used_at')
            ->delete();

        // Token آمن
        $token = Str::random(64);

        AdminPasswordResetToken::create([
            'admin_user_id' => $admin->id,

            // نخزن Hash فقط
            'token_hash' => hash('sha256', $token),

            // نفس المصدر اللي بيقرأه الإيميل، فما بينجرفوا عن بعض
            'expires_at' => now()->addMinutes(
                config('project_admin.reset_password_ttl')
            ),

            'created_at' => now(),
        ]);
$admin->notify(
    new AdminResetPasswordNotification(
        $token,
        $admin->email
    )
);
        // هذا هو الـToken الأصلي اللي رح ينبعت بالإيميل
        return $token;
    }


    public function resetPassword(array $data): void
{
    $tokenHash = hash('sha256', $data['token']);

    $resetToken = AdminPasswordResetToken::query()
        ->where('token_hash', $tokenHash)
        ->whereNull('used_at')
        ->where('expires_at', '>', now())
        ->whereHas('admin', function ($query) use ($data) {
            $query->where(
                'email',
                strtolower($data['email'])
            );
        })
        ->first();

    if (! $resetToken) {
        throw ValidationException::withMessages([
            'token' => 'The password reset link is invalid or expired.',
        ]);
    }

    DB::transaction(function () use ($resetToken, $data) {

        $admin = $resetToken->admin;

       $admin->update([
    'password' => $data['password'],
    'password_changed_at' => now(),
]);
        $resetToken->update([
            'used_at' => now(),
        ]);

        // إلغاء أي reset tokens ثانية للأدمن
        AdminPasswordResetToken::where(
            'admin_user_id',
            $admin->id
        )
            ->whereNull('used_at')
            ->delete();
    });
}
}