/*
|--------------------------------------------------------------------------
| Plan Types
|--------------------------------------------------------------------------
|
| مشتقة حرفياً من App\Salon\Resources\Plan\PlanResource — وهي **مش**
| نفس شكل مورد الأدمن: هون الحدود والأسعار مجمّعة في كائنات فرعية
| (limits · unit_pricing · pricing)، ومفيش حقول إدارية ولا is_active.
|
| كل القيم العشرية بترجع **نصوص** مش أرقام، لأن الموديل عليه
| decimal:2 casts ولارافيل بيرجّعها string عشان ما تضيع الدقة في
| float. فبنحوّلها بـ Number() وقت العرض، مش قبل.
|
*/

/** أسعار محسوبة على السيرفر (PlanPricingService) — نصوص بخانتين. */
export type PlanPricing = {
  base_monthly_price: string
  monthly_price: string
  quarterly_price: string
  yearly_price: string
}

export type Plan = {
  id: number
  name: string
  description: string | null

  limits: {
    users: number
    branches: number
  }

  unit_pricing: {
    price_per_user: string
    price_per_branch: string
  }

  pricing: PlanPricing | null

  /*
  | الخطة بتنطلب بعرض سعر بدل طلب مباشر. بتغيّر الزر ومسار الشاشة:
  |
  |   false → POST /api/client/orders   (plan_id + billing_period)
  |   true  → POST /api/client/quotes   (+ requested_users/branches)
  |
  | السبب إن خطط "custom" ما إلها سعر ثابت — العدد بيحدّده العميل
  | وفريق المبيعات بيسعّره.
  */
  quote_enabled: boolean
}

export type BillingPeriod = 'monthly' | 'quarterly' | 'yearly'

export const BILLING_PERIODS: BillingPeriod[] = ['monthly', 'quarterly', 'yearly']

export const PERIOD_MONTHS: Record<BillingPeriod, number> = {
  monthly: 1,
  quarterly: 3,
  yearly: 12,
}
