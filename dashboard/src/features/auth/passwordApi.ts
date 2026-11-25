import { api } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Password Endpoints
|--------------------------------------------------------------------------
|
| الثلاثة بيرجّعوا { success, message } بلا data.
| منرجّع الـ message لأنه الشي الوحيد المفيد للعرض.
|
*/

/*
| POST /api/admin/auth/forgot-password   — عام، throttle:3,1
|
| الرد مقصود إنه مبهم: "If the email exists, a password reset link has
| been sent." — بيرجع 200 حتى لو الإيميل مش مسجّل، عشان ما يصير وسيلة
| لمعرفة مين عنده حساب. فالواجهة ما بتقدر — وما لازم — تميّز الحالتين.
*/
export async function forgotPassword(email: string): Promise<string> {
  const { data } = await api.post('/admin/auth/forgot-password', { email })
  return data?.message ?? 'If the email exists, a password reset link has been sent.'
}

/*
| POST /api/admin/auth/reset-password    — عام، throttle:5,1
|
| التوكن عمره 10 دقائق ولمرة وحدة (used_at). فالأخطاء المتوقعة:
| توكن منتهي، أو مستخدم سابقاً، أو إيميل غير مطابق — كلها 422.
*/
export type ResetPasswordPayload = {
  email: string
  token: string
  password: string
  password_confirmation: string
}

export async function resetPassword(payload: ResetPasswordPayload): Promise<string> {
  const { data } = await api.post('/admin/auth/reset-password', payload)
  return data?.message ?? 'Password reset successfully.'
}

/*
| POST /api/admin/auth/change-password   — يتطلب auth:admin-api
|
| رسالة الباك إند: "Password changed successfully. Please login again."
| فبعد النجاح لازم نسجّل خروج — الشاشة بتتكفّل بهاد.
|
| 'different:current_password' في التحقق، فالباك إند بيرفض لو الجديدة
| نفس القديمة.
*/
export type ChangePasswordPayload = {
  current_password: string
  password: string
  password_confirmation: string
}

export async function changePassword(payload: ChangePasswordPayload): Promise<string> {
  const { data } = await api.post('/admin/auth/change-password', payload)
  return data?.message ?? 'Password changed successfully.'
}
