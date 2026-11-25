import type { Payment } from './types'

/*
| شارة حالة الدفعة.
|
| الحالة لحالها مش كافية: reject() بتكتب 'failed'، فالمرفوض يدوياً
| والفاشل تقنياً بياخدوا نفس القيمة. منفرّق بينهم بـ rejected_at —
| وهاد فرق بيهمّ الأدمن: الأول قراره هو، والتاني عطل.
*/

const TONE: Record<string, string> = {
  pending: 'border-warning/25 bg-warning/12 text-warning',
  paid: 'border-success/25 bg-success/12 text-success',
  failed: 'border-danger/25 bg-danger/12 text-danger',
  cancelled: 'border-greige/40 bg-soft-gray/40 text-muted',
  refunded: 'border-greige/40 bg-soft-gray/40 text-muted',
}

export function StatusPill({ payment }: { payment: Pick<Payment, 'payment_status' | 'rejected_at'> }) {
  const tone = TONE[payment.payment_status] ?? 'border-line bg-ivory text-muted'

  const label =
    payment.payment_status === 'pending'
      ? 'Awaiting review'
      : payment.payment_status === 'paid'
        ? 'Verified'
        : payment.payment_status === 'failed'
          ? payment.rejected_at
            ? 'Rejected'
            : 'Failed'
          : payment.payment_status.charAt(0).toUpperCase() + payment.payment_status.slice(1)

  return (
    <span
      className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${tone}`}
    >
      {label}
    </span>
  )
}
