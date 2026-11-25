import type { RegistrationStatus } from './types'

/*
| شارة حالة خاصة بالتسجيلات.
|
| ما استعملنا StatusPill المشتركة لأن خريطتها مبنية لحالات التفعيل،
| وفيها مفاتيح زي pending بمعنى مختلف تماماً ("الرابط شغّال"). خلط
| مجالين في خريطة وحدة بيخلّي أي إضافة لاحقة تصطدم بغيرها.
*/

const TONE: Record<RegistrationStatus, string> = {
  pending_verification: 'border-warning/25 bg-warning/12 text-warning',
  verified: 'border-success/25 bg-success/12 text-success',
  expired: 'border-greige/40 bg-soft-gray/40 text-muted',
}

const LABEL: Record<RegistrationStatus, string> = {
  pending_verification: 'Awaiting verification',
  verified: 'Verified',
  expired: 'Expired',
}

export function StatusPill({ status }: { status: RegistrationStatus }) {
  const tone = TONE[status] ?? 'border-line bg-ivory text-muted'
  const label = LABEL[status] ?? status

  return (
    <span
      className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${tone}`}
    >
      {label}
    </span>
  )
}
