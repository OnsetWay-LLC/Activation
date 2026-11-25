import type { TenantStatus } from './api'

const TONE: Record<TenantStatus, string> = {
  provisioning: 'border-warning/25 bg-warning/12 text-warning',
  active: 'border-success/25 bg-success/12 text-success',
  failed: 'border-danger/25 bg-danger/12 text-danger',
  suspended: 'border-greige/40 bg-soft-gray/40 text-muted',
}

const LABEL: Record<TenantStatus, string> = {
  provisioning: 'Setting up',
  active: 'Live',
  failed: 'Setup failed',
  suspended: 'Suspended',
}

export function StatusPill({ status }: { status: TenantStatus }) {
  return (
    <span
      className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${
        TONE[status] ?? 'border-line bg-ivory text-muted'
      }`}
    >
      {LABEL[status] ?? status}
    </span>
  )
}
