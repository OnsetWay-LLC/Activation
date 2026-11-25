/*
|--------------------------------------------------------------------------
| Registration Types
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\Registration\RegistrationResource.
|
| onboarding_expires_at لسه مش ضمن الـResource، فما بينعرض.
|
*/

export type RegistrationStatus = 'pending_verification' | 'verified' | 'expired'

export type Registration = {
  id: number

  name: string
  email: string
  phone: string | null

  /*
  | الاثنان مطلوبان وقت التسجيل (CreateRegistrationRequest)، فعملياً
  | ما بيكونوا فاضيين. النوع بيسمح بـnull لأن الصفوف القديمة أو
  | المُدخَلة يدوياً ممكن تكون بلاهم.
  */
  business_name: string | null
  address: string | null

  status: RegistrationStatus

  /*
  | بينتكتب مع status = 'verified' في نفس التحديث (verifyEmail).
  | يعني الاثنين ما بينفصلوا عملياً — لهيك الشاشة بتعرض شارة حالة
  | وحدة وتاريخ التحقق كمعلومة مساندة، مش عمودين بيقولوا نفس الإشي.
  */
  email_verified_at: string | null

  /** معرّف الأدمن اللي عدّل آخر مرة — بلا اسم، فما بينعرض. */
  updated_by: number | null

  created_at: string | null
  updated_at: string | null
}

/*
| الباك إند بيقبل هدول التلاتة فقط (UpdateRegistrationRequest).
| status و email_verified_at مش ضمنهم — ما بينتغيّروا من اللوحة.
*/
export type UpdateRegistrationPayload = {
  name?: string
  email?: string
  phone?: string | null
}

export type RegistrationFilters = {
  search?: string
  status?: string
  page?: number
  per_page?: number
}
