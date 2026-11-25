import type { QuoteStatus } from './types'

const TONE: Record<QuoteStatus, string> = {
  pending: 'border-warning/25 bg-warning/12 text-warning',
  approved: 'border-success/25 bg-success/12 text-success',
  rejected: 'border-danger/25 bg-danger/12 text-danger',
  expired: 'border-greige/40 bg-soft-gray/40 text-muted',
}

const LABEL: Record<QuoteStatus, string> = {
  pending: 'Awaiting price',
  approved: 'Approved',
  rejected: 'Rejected',
  expired: 'Expired',
}

export function StatusPill({ status }: { status: QuoteStatus }) {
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
