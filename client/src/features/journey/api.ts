import { api, setToken, unwrap } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Onboarding Journey
|--------------------------------------------------------------------------
|
| GET /api/client/status  — وين صار العميل في الرحلة.
|
| المرحلة محسوبة على السيرفر عن قصد: قواعدها موزّعة على خمس جداول
| (orders · payments · quotes · subscriptions · activations)، وما في
| GET للطلبات ولا للاشتراكات تقدر الواجهة تبنيها منه.
|
*/

export const STAGES = [
  'choose_plan',
  'quote_pending',
  'awaiting_payment',
  'payment_review',
  'payment_rejected',
  'awaiting_activation',
  'activation_sent',
  'activating',
  'activation_failed',
  'ready',
] as const

export type Stage = (typeof STAGES)[number]

export type OnboardingStatus = {
  stage: Stage

  order: {
    id: number
    status: string
    billing_period: string
    final_price: string
    plan_name: string | null
  } | null

  payment: {
    id: number
    status: string
    method: string
    amount: string
    rejection_reason: string | null
  } | null

  quote: { id: number; status: string } | null

  subscription: {
    id: number
    status: string
    plan_name: string | null
    expires_at: string | null
  } | null

  /** المستأجر جاهز عند المنتج — بنعرض زر «افتح المنتج». */
  ready: boolean

  product: { code: string; name: string; app_url: string | null } | null

  tenant: { code: string | null; name: string | null } | null
}

export async function fetchStatus(): Promise<OnboardingStatus> {
  const { data } = await api.get('/client/status')
  return unwrap<OnboardingStatus>(data)
}

/* ------------------------------------------------------------------ */

/*
| بعد التفعيل العميل بيشتغل داخل المنتج نفسه (الصالون، المطعم…) —
| نظام مستقل بحساباته. هون بس منحوّله لرابط المنتج.
|
| الخروج بيمسح توكن العميل فقط.
*/
export function signOutEverywhere(): void {
  setToken(null)
}
