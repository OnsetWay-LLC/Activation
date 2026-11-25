import type { BillingPeriod, PlanPricing } from './types'

/*
|--------------------------------------------------------------------------
| Client-side mirror of App\Shared\Services\PlanPricingService
|--------------------------------------------------------------------------
|
| ليش منعيد الحساب أصلاً والسيرفر بيرجّعه جاهز؟
| لأن نموذج التعديل بيعرض الأسعار وهي عم تتكتب — قبل ما ينحفظ إشي.
| بلا هاد، بتضل تحفظ وتشوف النتيجة وترجع تعدّل.
|
| السيرفر بيستخدم bcmath، و bcmath **بتقصّ** (truncate) مش بتقرّب.
| فلو حسبنا هون بـ Math.round رح تختلف النتيجة بقرش في حالات الحافة،
| والفرق بين المعاينة والمحفوظ أسوأ من عدم وجود معاينة. لهيك كل
| عملية تحت بتقلّد نفس الـ scale ونفس القص:
|
|   bcmul(a, b, 4)   →  trunc(a * b, 4)
|   bcdiv(a, 100, 6) →  trunc(a / 100, 6)
|   roundMoney(x)    →  trunc(x + 0.005, 2)   ← تقريب لأعلى عند النص
|
| المصدر الوحيد للحقيقة يبقى السيرفر: بعد الحفظ منعرض pricing الراجع
| منه، مش المحسوب هون.
|
*/

export type PriceInputs = {
  user_limit: number
  branch_limit: number
  warehouse_limit: number
  price_per_user: number
  price_per_branch: number
  price_per_warehouse: number
  monthly_discount_percent: number
  quarterly_discount_percent: number
  yearly_discount_percent: number
}

/*
| قصّ لعدد خانات محدد.
|
| toFixed(scale + 4) أولاً عن قصد: 0.1 * 3 في الـ IEEE-754 بتطلع
| 0.30000000000000004، والقص المباشر بياخدها 0.3000 صح — بس
| 1.005 * 100 بتطلع 100.49999999999999 والقص بيعطي 1.00 بدل 1.01.
| التقريب لأربع خانات زيادة بيلغي ضجيج التمثيل قبل القص، وبيضل
| أدق بكثير من قيمة الخانة اللي منقصّ عندها.
*/
function trunc(value: number, scale: number): number {
  if (!Number.isFinite(value)) return 0

  const settled = Number(value.toFixed(scale + 4))
  const factor = 10 ** scale

  /* Math.trunc مش floor: bcmath بتقصّ باتجاه الصفر */
  return Math.trunc(settled * factor) / factor
}

/** bcadd($amount, '0.005', 2) — تقريب نقدي لأعلى عند النص. */
function roundMoney(amount: number): number {
  return trunc(amount + 0.005, 2)
}

/** سعر الشهر الواحد قبل أي خصم مدة. */
export function calcBaseMonthly(input: PriceInputs): number {
  const users = trunc(input.user_limit * input.price_per_user, 4)
  const branches = trunc(input.branch_limit * input.price_per_branch, 4)
  const warehouses = trunc(input.warehouse_limit * input.price_per_warehouse, 4)

  /*
    نفس ترتيب bcadd في PlanPricingService: (users + branches) ثم
    + warehouses. الترتيب بيفرق — كل bcadd بتقصّ على أربع خانات،
    وجمعهم بترتيب تاني بيعطي فلساً مختلفاً في الحالات الحدّية،
    فتطلع معاينة الواجهة مخالفة لسعر الخادم.
  */
  return roundMoney(trunc(trunc(users + branches, 4) + warehouses, 4))
}

function calcPeriod(baseMonthly: number, months: number, discountPercent: number): number {
  const gross = trunc(baseMonthly * months, 4)

  const rate = trunc(discountPercent / 100, 6)
  const cut = trunc(gross * rate, 4)

  return roundMoney(trunc(gross - cut, 4))
}

/** نفس مخرجات calculateAllPrices() بالضبط، بس كأرقام. */
export function calcPricing(input: PriceInputs) {
  const base = calcBaseMonthly(input)

  return {
    base_monthly_price: base,
    monthly_price: calcPeriod(base, 1, input.monthly_discount_percent),
    quarterly_price: calcPeriod(base, 3, input.quarterly_discount_percent),
    yearly_price: calcPeriod(base, 12, input.yearly_discount_percent),
  }
}

/* ------------------------------------------------------------------ */
/* Formatting                                                          */
/* ------------------------------------------------------------------ */

/*
| تنسيق النقود انتقل لـ lib/money عشان شاشة عروض الأسعار تستعمله كمان.
| منعيد تصديره من هون عشان ما ينكسر أي استيراد قائم.
*/
export { amount, CURRENCY_CODE, money } from '@/lib/money'

/** نسبة بلا أصفار زائدة: "15.00" → "15" و "12.50" → "12.5" */
export function percent(value: string | number | null | undefined): string {
  const n = typeof value === 'string' ? Number(value) : (value ?? 0)
  if (!Number.isFinite(n)) return '0'

  return String(Number(n.toFixed(2)))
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
