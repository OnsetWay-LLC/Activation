import { useEffect, useState, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDate, formatDateTime, relativeTime } from '@/lib/date'
import { money } from '@/lib/money'
import { useDebounced } from '@/lib/useDebounced'
import { listLimitRequests, quoteLimitRequest, rejectLimitRequest, showLimitRequest } from './api'
import type { AdminLimitRequest, LimitRequestStatus, LimitResource } from './types'

/*
|--------------------------------------------------------------------------
| Limit requests (Upgrade / Downgrade)
|--------------------------------------------------------------------------
|
| صالون بيطلب يزيد/ينقص مستخدمين أو فروع أو مستودعات من شاشة «مستخدمو
| النظام». الطلب بيوصل هون، انت بتحط السعر (مقترح: سعر الوحدة × العدد ×
| الأيام الباقية/30) ← بيوصل للصالون ← بيقبل ويدفع ← الدفعة بتطلع بشاشة
| Payments، والتحقق منها بيطبّق الحد فوراً بنفس تاريخ الانتهاء.
|
*/

const STATUS_FILTERS: Array<{ value: string; label: string }> = [
  { value: 'open', label: 'Open' },
  { value: 'pending', label: 'Needs price' },
  { value: 'quoted', label: 'Offer sent' },
  { value: 'awaiting_payment', label: 'Awaiting payment' },
  { value: 'applied', label: 'Applied' },
  { value: 'rejected', label: 'Rejected' },
  { value: '', label: 'All' },
]

const TONE: Record<LimitRequestStatus, string> = {
  pending: 'border-warning/25 bg-warning/12 text-warning',
  quoted: 'border-taupe/50 bg-sand text-muted',
  awaiting_payment: 'border-warning/25 bg-warning/12 text-warning',
  applied: 'border-success/25 bg-success/12 text-success',
  rejected: 'border-danger/25 bg-danger/12 text-danger',
  declined: 'border-greige/40 bg-soft-gray/40 text-muted',
  cancelled: 'border-greige/40 bg-soft-gray/40 text-muted',
  expired: 'border-greige/40 bg-soft-gray/40 text-muted',
}

const LABEL: Record<LimitRequestStatus, string> = {
  pending: 'Needs price',
  quoted: 'Offer sent',
  awaiting_payment: 'Awaiting payment',
  applied: 'Applied',
  rejected: 'Rejected',
  declined: 'Declined by customer',
  cancelled: 'Cancelled',
  expired: 'Offer expired',
}

const RES_LABEL: Record<LimitResource, [string, string]> = {
  users: ['user', 'users'],
  branches: ['branch', 'branches'],
  warehouses: ['warehouse', 'warehouses'],
}

function resLabel(resource: LimitResource, n: number): string {
  return RES_LABEL[resource][n === 1 ? 0 : 1]
}

function Pill({ status }: { status: LimitRequestStatus }) {
  return (
    <span className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${TONE[status] ?? 'border-line bg-ivory text-muted'}`}>
      {LABEL[status] ?? status}
    </span>
  )
}

function change(r: AdminLimitRequest): string {
  return `${r.direction === 'decrease' ? '−' : '+'}${r.quantity} ${resLabel(r.resource, r.quantity)}`
}

export default function LimitRequestsPage() {
  const [params, setParams] = useSearchParams()
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('open')
  const [page, setPage] = useState(1)
  const [reviewing, setReviewing] = useState<number | null>(() => Number(params.get('request') ?? 0) || null)
  const debounced = useDebounced(search)

  useEffect(() => {
    const fromLink = Number(params.get('request') ?? 0) || null
    if (fromLink) setReviewing(fromLink)
  }, [params])

  const query = useQuery({
    queryKey: ['limit-requests', { search: debounced, status, page }],
    queryFn: () => listLimitRequests({ search: debounced || undefined, status: status || undefined, page, per_page: 20 }),
  })

  const close = () => {
    setReviewing(null)
    if (params.has('request')) {
      params.delete('request')
      setParams(params, { replace: true })
    }
  }

  const counts = query.data?.counts ?? {}

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-6">
        <h1 className="text-3xl text-charcoal">Limit requests</h1>
        <p className="mt-1.5 text-sm text-muted">
          Customers asking to add or remove users, branches or warehouses. Set a price — the customer accepts and pays, and the
          limit changes once you verify the payment.
        </p>
      </header>

      <div className="mb-5 flex flex-wrap items-center gap-3">
        <div className="min-w-[240px] flex-1">
          <Input
            placeholder="Search customer, requester…"
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
          />
        </div>
        <div className="flex flex-wrap gap-1.5">
          {STATUS_FILTERS.map((f) => {
            const n = f.value === 'open' ? (counts.pending ?? 0) + (counts.quoted ?? 0) + (counts.awaiting_payment ?? 0) : f.value ? counts[f.value] : undefined
            return (
              <button
                key={f.value}
                type="button"
                onClick={() => {
                  setStatus(f.value)
                  setPage(1)
                }}
                aria-pressed={status === f.value}
                className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                  status === f.value ? 'border-charcoal bg-charcoal text-ivory' : 'border-line bg-surface text-muted hover:bg-sand/50'
                }`}
              >
                {f.label}
                {n ? <span className="ms-1.5 tabular-nums opacity-70">{n}</span> : null}
              </button>
            )
          })}
        </div>
      </div>

      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton cols={6} />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.items.length === 0 ? (
          <EmptyState title="No requests here" hint="Requests appear when a customer owner asks to change a limit from System users." />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[900px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Request</th>
                  <th className="px-6 py-3 font-normal">Customer</th>
                  <th className="px-6 py-3 font-normal">Change</th>
                  <th className="px-6 py-3 text-right font-normal">Suggested</th>
                  <th className="px-6 py-3 text-right font-normal">Price</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 text-right font-normal">&nbsp;</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {query.data.items.map((r) => (
                  <tr key={r.id} className="align-top hover:bg-sand/20">
                    <td className="px-6 py-4">
                      <p className="text-charcoal tabular-nums">#{r.id}</p>
                      <p className="mt-0.5 text-xs whitespace-nowrap text-muted" title={formatDateTime(r.created_at)}>
                        {relativeTime(r.created_at)}
                      </p>
                    </td>
                    <td className="px-6 py-4">
                      <p className="text-charcoal">{r.tenant.name ?? r.tenant.id}</p>
                      <p className="mt-0.5 truncate text-xs text-muted">{r.requested_by.email ?? ''}</p>
                    </td>
                    <td className="px-6 py-4">
                      <p className="text-charcoal">{change(r)}</p>
                      <p className="mt-0.5 text-xs text-muted tabular-nums">
                        {r.current_limit} → {r.requested_limit}
                      </p>
                    </td>
                    <td className="px-6 py-4 text-right whitespace-nowrap text-muted tabular-nums">{r.suggested_price !== null ? money(r.suggested_price) : '—'}</td>
                    <td className="px-6 py-4 text-right whitespace-nowrap text-charcoal tabular-nums">{r.price !== null ? money(r.price) : '—'}</td>
                    <td className="px-6 py-4">
                      <Pill status={r.status} />
                    </td>
                    <td className="px-6 py-4 text-right">
                      <Button variant={r.status === 'pending' ? 'primary' : 'secondary'} onClick={() => setReviewing(r.id)}>
                        {r.status === 'pending' ? 'Price it' : 'Open'}
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {query.data && query.data.lastPage > 1 && (
        <div className="mt-6 flex items-center justify-between text-sm text-muted">
          <span>
            Page {query.data.currentPage} of {query.data.lastPage} · {query.data.total} total
          </span>
          <div className="flex gap-2">
            <Button variant="secondary" disabled={page <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))}>
              Previous
            </Button>
            <Button variant="secondary" disabled={page >= query.data.lastPage} onClick={() => setPage((p) => p + 1)}>
              Next
            </Button>
          </div>
        </div>
      )}

      {reviewing !== null && <Review id={reviewing} onClose={close} />}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Review({ id, onClose }: { id: number; onClose: () => void }) {
  const client = useQueryClient()
  const query = useQuery({ queryKey: ['limit-request', id], queryFn: () => showLimitRequest(id) })
  const r = query.data

  const [price, setPrice] = useState('')
  const [days, setDays] = useState('7')
  const [note, setNote] = useState('')
  const [rejecting, setRejecting] = useState(false)
  const [reason, setReason] = useState('')

  useEffect(() => {
    if (!r) return
    setPrice(r.price ?? r.suggested_price ?? '')
    setNote(r.admin_note ?? '')
  }, [r])

  const done = () => {
    void client.invalidateQueries({ queryKey: ['limit-requests'] })
    void client.invalidateQueries({ queryKey: ['limit-request', id] })
    void client.invalidateQueries({ queryKey: ['notifications'] })
  }

  const quote = useMutation({
    mutationFn: () => quoteLimitRequest(id, { price: Number(price), valid_days: Number(days) || 7, admin_note: note.trim() || undefined }),
    onSuccess: done,
  })
  const reject = useMutation({
    mutationFn: () => rejectLimitRequest(id, reason.trim()),
    onSuccess: () => {
      setRejecting(false)
      done()
    },
  })

  const priceOk = price !== '' && Number.isFinite(Number(price)) && Number(price) >= 0
  const daysOk = Number(days) >= 1 && Number(days) <= 60
  const editable = r?.status === 'pending' || r?.status === 'quoted'
  const busy = quote.isPending || reject.isPending
  const error = quote.error ?? reject.error

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-4xl flex-col overflow-hidden">
        <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
          <div className="flex items-center gap-3">
            <h2 className="font-display text-xl text-charcoal">Limit request #{id}</h2>
            {r && <Pill status={r.status} />}
          </div>
          <Button type="button" variant="ghost" onClick={onClose}>
            Close
          </Button>
        </header>

        {query.isPending ? (
          <div className="px-7 py-24 text-center text-sm text-greige">Loading…</div>
        ) : query.isError || !r ? (
          <div className="px-7 py-24 text-center text-sm text-danger">{errorMessage(query.error)}</div>
        ) : (
          <div className="grid min-h-0 flex-1 overflow-y-auto lg:grid-cols-[1fr_1fr] lg:overflow-hidden">
            <div className="px-7 py-6 lg:overflow-y-auto">
              <Section title="Customer">
                <p className="text-charcoal">{r.tenant.name ?? r.tenant.id}</p>
                {r.owner?.email && <p className="mt-0.5 text-xs text-muted">Owner: {r.owner.name ?? ''} · {r.owner.email}</p>}
                {r.requested_by.email && (
                  <p className="mt-0.5 text-xs text-muted">
                    Requested by {r.requested_by.name ?? ''} · {r.requested_by.email}
                  </p>
                )}
              </Section>

              <Section title="What they asked for">
                <dl className="space-y-2 text-sm">
                  <Row label="Change" value={change(r)} />
                  <Row label="Limit" value={`${r.current_limit} → ${r.requested_limit}`} />
                  {r.direction === 'decrease' && r.keep?.[r.resource] && (
                    <Row label="Chosen to keep" value={`${r.keep[r.resource]?.length ?? 0} ${resLabel(r.resource, r.keep[r.resource]?.length ?? 0)}`} />
                  )}
                </dl>
                {r.note && <p className="mt-3 rounded-lg bg-sand/40 px-3 py-2 text-sm text-charcoal">“{r.note}”</p>}
              </Section>

              {r.subscription && (
                <Section title="Subscription" hint="Same expiry date — the change applies for the rest of the current period.">
                  <dl className="space-y-2 text-sm">
                    <Row label="Plan" value={`${r.subscription.plan ?? '—'} · ${r.subscription.billing_period}`} />
                    <Row label="Status" value={r.subscription.status} />
                    <Row label="Expires" value={formatDate(r.subscription.expires_at)} />
                    {r.subscription.limits && (
                      <Row
                        label="Current limits"
                        value={`${r.subscription.limits.users} users · ${r.subscription.limits.branches} branches · ${r.subscription.limits.warehouses} warehouses`}
                      />
                    )}
                    <Row label={`Price per ${resLabel(r.resource, 1)} / month`} value={r.subscription.unit_price !== null ? money(r.subscription.unit_price) : '—'} />
                  </dl>
                </Section>
              )}

              <Section title="Timeline">
                <dl className="space-y-2 text-xs">
                  <Row label="Requested" value={formatDateTime(r.created_at)} />
                  {r.quoted_at && <Row label={`Priced${r.quoted_by ? ` by ${r.quoted_by}` : ''}`} value={formatDateTime(r.quoted_at)} />}
                  {r.responded_at && <Row label="Customer accepted" value={formatDateTime(r.responded_at)} />}
                  {r.applied_at && <Row label="Applied" value={formatDateTime(r.applied_at)} />}
                </dl>
              </Section>
            </div>

            <div className="border-t border-line bg-sand/20 px-7 py-6 lg:overflow-y-auto lg:border-t-0 lg:border-l">
              {error && <p className="mb-4 rounded-lg border border-danger/25 bg-danger/10 px-3 py-2 text-sm text-danger">{errorMessage(error)}</p>}

              {editable && !rejecting && (
                <Section
                  title={r.status === 'quoted' ? 'Update the offer' : 'Set the price'}
                  hint={
                    r.suggested_price !== null && Number(r.suggested_price) > 0
                      ? `Suggested ${money(r.suggested_price)} = unit price × ${r.quantity} × days left / 30. Use 0 to apply free.`
                      : 'A removal is usually free (0) — the customer then applies it at once.'
                  }
                >
                  <div className="space-y-3">
                    <label className="block text-xs text-muted">
                      Price (JOD)
                      <Input type="number" min={0} step="0.01" value={price} onChange={(e) => setPrice(e.target.value)} className="mt-1" />
                    </label>
                    <label className="block text-xs text-muted">
                      Offer valid for (days)
                      <Input type="number" min={1} max={60} value={days} onChange={(e) => setDays(e.target.value)} className="mt-1" />
                    </label>
                    <label className="block text-xs text-muted">
                      Note to the customer (optional)
                      <Input value={note} maxLength={1000} onChange={(e) => setNote(e.target.value)} className="mt-1" />
                    </label>
                    <div className="flex flex-wrap gap-2 pt-1">
                      <Button onClick={() => quote.mutate()} loading={quote.isPending} disabled={!priceOk || !daysOk || busy}>
                        {r.status === 'quoted' ? 'Resend offer' : 'Send offer'}
                      </Button>
                      <Button variant="ghost" onClick={() => setRejecting(true)} disabled={busy}>
                        Reject
                      </Button>
                    </div>
                  </div>
                </Section>
              )}

              {editable && rejecting && (
                <Section title="Reject the request" hint="The customer sees this reason.">
                  <Input value={reason} maxLength={1000} onChange={(e) => setReason(e.target.value)} placeholder="Reason…" />
                  <div className="mt-3 flex gap-2">
                    <Button onClick={() => reject.mutate()} loading={reject.isPending} disabled={reason.trim().length < 3}>
                      Reject request
                    </Button>
                    <Button variant="ghost" onClick={() => setRejecting(false)}>
                      Back
                    </Button>
                  </div>
                </Section>
              )}

              {!editable && (
                <Section title="Outcome">
                  <dl className="space-y-2 text-sm">
                    <Row label="Price" value={r.price !== null ? money(r.price) : '—'} />
                    {r.admin_note && <Row label="Your note" value={r.admin_note} />}
                    {r.rejection_reason && <Row label={`Rejected${r.rejected_by ? ` by ${r.rejected_by}` : ''}`} value={r.rejection_reason} />}
                    {r.payment && (
                      <>
                        <Row label="Payment" value={`${money(r.payment.amount)} · ${r.payment.method ?? '—'} · ${r.payment.status}`} />
                        {r.payment.reference && <Row label="Reference" value={r.payment.reference} />}
                      </>
                    )}
                  </dl>
                  {r.status === 'awaiting_payment' && (
                    <p className="mt-3 text-xs text-muted">
                      Verify the payment from <a href="/payments" className="underline underline-offset-4">Payments</a> — the limit changes as soon as it is
                      marked paid.
                    </p>
                  )}
                </Section>
              )}
            </div>
          </div>
        )}
      </Card>
    </div>
  )
}

function Section({ title, hint, children }: { title: string; hint?: string; children: ReactNode }) {
  return (
    <section className="mb-6 last:mb-0">
      <h3 className="text-xs tracking-wide text-muted uppercase">{title}</h3>
      {hint && <p className="mt-1 text-xs text-greige">{hint}</p>}
      <div className="mt-2.5">{children}</div>
    </section>
  )
}

function Row({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="text-muted">{label}</dt>
      <dd className="text-right text-charcoal">{value}</dd>
    </div>
  )
}
