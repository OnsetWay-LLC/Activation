import type { Payment } from './types'

/*
| شارة «تجديد · ترقية/تخفيض/نفس الخطة» + رمز الصالون.
|
| طلب التجديد بيجي من صالون قائم: التحقق بيمدّد اشتراكه هو (ما في صالون
| جديد ولا رابط تفعيل). الشارة بتفرّقه بلمحة عن تسجيل جديد بالقائمة.
*/

const CHANGE_LABEL: Record<string, string> = {
  upgrade: 'Upgrade',
  downgrade: 'Downgrade',
  same: 'Same plan',
}

const CHANGE_TONE: Record<string, string> = {
  upgrade: 'border-success/25 bg-success/10 text-success',
  downgrade: 'border-warning/25 bg-warning/12 text-warning',
  same: 'border-line bg-sand/50 text-muted',
}

/*
| addon = طلب تعديل حدود من صالون قائم (Limit requests): التحقق بيطبّق الحد
| الجديد فوراً على نفس الاشتراك بنفس تاريخ الانتهاء — مش تمديد ولا صالون جديد.
| منعامله كـ«صالون قائم» بكل مكان بيفرّق الجديد عن القائم.
*/
export function isAddon(payment: Pick<Payment, 'order'>): boolean {
  return payment.order.order_type === 'addon'
}

export function isRenewal(payment: Pick<Payment, 'order'>): boolean {
  return payment.order.order_type === 'renewal' || isAddon(payment)
}

export function changeLabel(change: string | null | undefined): string {
  return change ? (CHANGE_LABEL[change] ?? change) : '—'
}

export function RenewalBadge({ payment, withTenant = true }: { payment: Pick<Payment, 'order'>; withTenant?: boolean }) {
  if (!isRenewal(payment)) return null

  const change = payment.order.change_type ?? null
  const tone = (change && CHANGE_TONE[change]) || 'border-line bg-sand/50 text-muted'

  return (
    <span className="inline-flex flex-wrap items-center gap-1.5">
      <span
        data-renewal-badge={change ?? ''}
        className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] whitespace-nowrap ${tone}`}
      >
        {isAddon(payment) ? 'Limit change' : 'Renewal'}{change ? ` · ${changeLabel(change)}` : ''}
      </span>

      {withTenant && payment.order.tenant?.code && (
        <span className="rounded-md bg-sand/60 px-1.5 py-0.5 text-[11px] tracking-wide text-muted tabular-nums">
          {payment.order.tenant.code}
        </span>
      )}
    </span>
  )
}
