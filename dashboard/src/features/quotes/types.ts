/*
|--------------------------------------------------------------------------
| Quote Types
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\Quote\QuoteResource.
|
| دورة حياة العرض في الباك إند:
|
|   pending   ← العميل بيطلب سعر مخصّص (Salon\QuoteService::create)
|   approved  ← الأدمن بيحدّد final_price وبينبعت إيميل للعميل
|   rejected  ← الأدمن بيرفض بسبب مكتوب، و final_price بيرجع null
|
| 'expired' موجودة كخيار فلترة في ListQuotesRequest بس ما في كود
| بيكتبها، و valid_until ما بينكتب أبداً. فالحالة عملياً مش موجودة.
|
*/

export type QuoteStatus = 'pending' | 'approved' | 'rejected' | 'expired'

export type QuoteBillingPeriod = 'monthly' | 'quarterly' | 'yearly'

export const PERIOD_MONTHS: Record<QuoteBillingPeriod, number> = {
  monthly: 1,
  quarterly: 3,
  yearly: 12,
}

export type AdminRef = {
  id: number
  name: string
}

export type Quote = {
  id: number

  client: {
    id: number | null
    name: string | null
    email: string | null
    phone: string | null
  }

  plan: {
    id: number | null
    name: string | null
  }

  requested_users: number
  requested_branches: number
  billing_period: QuoteBillingPeriod

  pricing: {
    /** نسخة من سعر الخطة وقت الطلب — مش السعر الحالي للخطة. */
    price_per_user: string
    price_per_branch: string

    /** (users × سعر المستخدم + branches × سعر الفرع) × عدد الشهور. */
    base_price: string

    /** السعر المتفَق عليه. null قبل ما يحدّده الأدمن، وبعد الرفض. */
    final_price: string | null
  }

  status: QuoteStatus

  approval: {
    approved_by: AdminRef | null
    approved_at: string | null
    rejected_by: AdminRef | null
    rejected_at: string | null
    rejection_reason: string | null
  }

  /** ما بينكتب في أي مكان بالباك إند — دايماً null. */
  valid_until: string | null

  /*
  | بينكتب في send() فقط. approve() بتبعت نفس الإيميل بس ما بتلمس
  | هذا الحقل، فعرض أول بتكون sent_at فيه null مع إن الإيميل انبعت.
  */
  sent_at: string | null

  created_at: string | null
  updated_at: string | null
}

export type QuoteFilters = {
  search?: string
  status?: string
  billing_period?: string
  plan_id?: number
  page?: number
  per_page?: number
}
