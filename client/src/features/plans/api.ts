import { api, unwrap, PRODUCT_CODE } from '@/lib/api'
import type { BillingPeriod, Plan, PlanPricing } from './types'

/*
| GET  /api/client/plans      عام — بينعرض قبل الدخول كمان
| POST /api/client/orders     محمي بـ client-api
| POST /api/client/quotes     محمي بـ client-api
|
| الأسعار بترجع محسوبة من السيرفر في حقل pricing، فما في مرآة
| حسابية هون. لوحة الأدمن عندها مرآة bcmath لأنها بتعرض السعر وهو
| عم يتكتب قبل الحفظ — هون ما في تعديل، فالسيرفر هو المصدر الوحيد.
*/

export async function fetchPlans(): Promise<Plan[]> {
  const { data } = await api.get('/client/plans', { params: { product: PRODUCT_CODE } })
  return unwrap<Plan[]>(data) ?? []
}

/*
| مشتق من AppSalonResourcesOrderOrderResource.
|
| السعر النهائي اسمه final_price مش total_amount: الطلب بيخزّن
| التفصيل كله (الأساس · نسبة خصم المدة · مبلغها · الخصم الإضافي)
| عشان الفاتورة تبقى قابلة للتفسير بعد سنة حتى لو تغيّرت الخطة.
*/
export type Order = {
  id: number
  plan: { id: number; name: string | null }
  billing_period: BillingPeriod

  limits: { users: number; branches: number }
  unit_pricing: { price_per_user: string; price_per_branch: string }

  pricing: {
    base_price: string
    billing_discount_percent: string
    billing_discount_amount: string
    price_after_billing_discount: string
    additional_discount: {
      type: string | null
      value: string | null
      amount: string
    }
    final_price: string
  }

  status: string
  created_at: string | null
}

export async function createOrder(
  planId: number,
  billingPeriod: BillingPeriod,
): Promise<Order> {
  const { data } = await api.post('/client/orders', {
    plan_id: planId,
    billing_period: billingPeriod,
  })

  return unwrap<Order>(data)
}

export type QuoteInput = {
  planId: number
  users: number
  branches: number
  /* الإضافيون وحدهم — كل صالون بياخد مستودعاً افتراضياً مجاناً. */
  warehouses: number
  billingPeriod: BillingPeriod
}

export async function createQuote(input: QuoteInput): Promise<void> {
  await api.post('/client/quotes', {
    plan_id: input.planId,
    requested_users: input.users,
    requested_branches: input.branches,
    requested_warehouses: input.warehouses,
    billing_period: input.billingPeriod,
  })
}

/* ------------------------------------------------------------------ */

/** السعر المعروض لمدة معيّنة من كائن pricing الراجع من السيرفر. */
export function priceFor(pricing: PlanPricing | null, period: BillingPeriod): number {
  if (!pricing) return 0

  const raw =
    period === 'monthly'
      ? pricing.monthly_price
      : period === 'quarterly'
        ? pricing.quarterly_price
        : pricing.yearly_price

  return Number(raw) || 0
}
