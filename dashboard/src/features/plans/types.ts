/*
|--------------------------------------------------------------------------
| Plan Types
|--------------------------------------------------------------------------
|
| مشتقة حرفياً من App\ProjectAdmin\Resources\Plans\PlanResource.
|
| كل الحقول العشرية بترجع **نصوص** مش أرقام — لأن الموديل مكتوب عليه
| casts من نوع decimal:2، ولارافيل بيرجّعها string عشان ما تضيع الدقة
| في float. فبنحوّلها بـ Number() وقت العرض أو الحساب، مش قبل.
|
*/

/** أسعار محسوبة على السيرفر (PlanPricingService) — كلها نصوص بخانتين. */
export type PlanPricing = {
  base_monthly_price: string
  monthly_price: string
  quarterly_price: string
  yearly_price: string
}

export type Plan = {
  id: number

  /* كل باقة تابعة لمنتج واحد (صالون، مطعم…). */
  product_id: number
  product: { id: number; code: string; name: string } | null

  name: string
  description: string | null

  user_limit: number
  branch_limit: number
  warehouse_limit: number

  price_per_user: string
  price_per_branch: string
  price_per_warehouse: string

  monthly_discount_percent: string
  quarterly_discount_percent: string
  yearly_discount_percent: string

  /*
  | سقف الخصم اليدوي المسموح لفريق المبيعات. مخزّن فقط — ما في كود
  | في الباك إند بيطبّقه أو بيتحقق منه لحد الآن (OrderService بيحط
  | additional_discount = null دايماً). فمنعرضه كمرجع، مش كسعر.
  */
  max_additional_discount_percent: string

  quote_enabled: boolean
  is_active: boolean

  pricing: PlanPricing | null

  created_by: number | null
  updated_by: number | null

  created_at: string | null
  updated_at: string | null
  deleted_at: string | null
}

/*
| الحمولة المرسَلة للإنشاء والتعديل. الباك إند بيقبل PATCH جزئي
| (كل القواعد 'sometimes')، بس منبعت النموذج كامل — أبسط وأوضح،
| وبيتجنّب حالة "حقل انمسح بالغلط لأنه ما انبعت".
*/
export type PlanPayload = {
  product_id: number
  name: string
  description: string | null
  user_limit: number
  branch_limit: number
  warehouse_limit: number
  price_per_user: number
  price_per_branch: number
  price_per_warehouse: number
  monthly_discount_percent: number
  quarterly_discount_percent: number
  yearly_discount_percent: number
  max_additional_discount_percent: number
  quote_enabled: boolean
  is_active: boolean
}

export type BillingPeriod = 'monthly' | 'quarterly' | 'yearly'

export const PERIOD_MONTHS: Record<BillingPeriod, number> = {
  monthly: 1,
  quarterly: 3,
  yearly: 12,
}

export const PERIOD_LABEL: Record<BillingPeriod, string> = {
  monthly: 'Monthly',
  quarterly: 'Quarterly',
  yearly: 'Yearly',
}
