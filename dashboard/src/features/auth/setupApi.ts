import { api } from '@/lib/api'

/*
| GET /api/admin/setup/status
|
| عام بلا مصادقة عن قصد — هاد أول نداء بيعمله التطبيق قبل ما يكون
| في أي حساب أصلاً.
|
| شكل الاستجابة مجرّد: { "setup_required": true|false }
| بلا غلاف success/data، فما منمرّره عبر unwrap().
*/

export async function getSetupStatus(): Promise<{ setup_required: boolean }> {
  const { data } = await api.get('/admin/setup/status')
  return data
}

/* ------------------------------------------------------------------ */

export type CreateSuperAdminPayload = {
  name: string
  email: string
  password: string
  password_confirmation: string
  setup_key: string
}

/*
| POST /api/admin/super-admin
|
| عام بلا مصادقة — بس محمي بـ setup_key بيتقارن في الباك إند بـ
| hash_equals مع ADMIN_INITIAL_SETUP_KEY من الـ .env، وبيرفض إذا كان
| في سوبر أدمن أصلاً.
|
| المفتاح بيكتبه المشغّل في النموذج عن قصد. حطّه في متغير VITE_ معناه
| نشره في حزمة الجافاسكربت لأي زائر — وهاد بيلغي الحماية كلها.
|
| الاستجابة: 201 { success, message, data: AdminResource }
| ما بيرجّع توكن، فبعد النجاح منوجّه لتسجيل الدخول.
*/

export async function createSuperAdmin(payload: CreateSuperAdminPayload): Promise<void> {
  await api.post('/admin/super-admin', payload)
}
