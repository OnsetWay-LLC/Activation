<?php

namespace App\Portal\Services\Auth;

use App\Models\RegistrationPasswordResetToken;
use App\Models\RegistrationUser;
use App\Portal\Notifications\Auth\ClientResetPasswordNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/*
| مرآة لـ ProjectAdmin\Services\Auth\AdminPasswordResetService، بجدول
| توكنات منفصل ومستخدمين منفصلين.
*/
class PasswordResetService
{
    public function createResetToken(string $email): void
    {
        $user = RegistrationUser::query()
            ->where('email', strtolower(trim($email)))
            ->first();

        /*
        | ما بنكشف إذا البريد مسجّل أو لا — الرد واحد في الحالتين.
        | الكشف بيخلّي النقطة أداة لمعرفة مين عنده حساب.
        */
        if (! $user) {
            return;
        }

        /* إلغاء أي توكن قديم غير مستخدم — طلب جديد بيبطّل القديم */
        RegistrationPasswordResetToken::query()
            ->where('registration_user_id', $user->id)
            ->whereNull('used_at')
            ->delete();

        $token = Str::random(64);

        RegistrationPasswordResetToken::create([
            'registration_user_id' => $user->id,

            /* hash فقط — تسريب القاعدة ما بيعطي روابط صالحة */
            'token_hash' => hash('sha256', $token),

            /* نفس المصدر اللي بيقرأه الإيميل، فما بينجرفوا عن بعض */
            'expires_at' => now()->addMinutes(
                config('client.reset_password_ttl')
            ),

            'created_at' => now(),
        ]);

        $user->notify(
            new ClientResetPasswordNotification($token, $user->email)
        );
    }

    public function resetPassword(array $data): void
    {
        $tokenHash = hash('sha256', $data['token']);

        $resetToken = RegistrationPasswordResetToken::query()
            ->where('token_hash', $tokenHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->whereHas('user', function ($query) use ($data) {
                $query->where('email', strtolower(trim($data['email'])));
            })
            ->first();

        /*
        | رسالة واحدة للحالات الثلاث (غير موجود · مستخدم · منتهي):
        | التفريق بينهم بيعطي مهاجماً معلومة عن توكنات غيره.
        */
        if (! $resetToken) {
            throw ValidationException::withMessages([
                'token' => 'The password reset link is invalid or expired.',
            ]);
        }

        DB::transaction(function () use ($resetToken, $data) {
            $user = $resetToken->user;

            /* التشفير من cast الموديل — نفس مسار التسجيل */
            $user->update(['password' => $data['password']]);

            $resetToken->update(['used_at' => now()]);

            /* أي توكن ثاني للمستخدم بيبطل — رابط واحد بيكفي */
            RegistrationPasswordResetToken::query()
                ->where('registration_user_id', $user->id)
                ->whereNull('used_at')
                ->delete();
        });
    }
}
