import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime, relativeTime } from '@/lib/date'
import { money } from '@/lib/money'
import { useDebounced } from '@/lib/useDebounced'
import { listPayments } from './api'
import { PaymentReview } from './PaymentReview'
import { RenewalBadge, isRenewal } from './RenewalBadge'
import { StatusPill } from './StatusPill'
import type { Payment } from './types'

/*
|--------------------------------------------------------------------------
| Payments
|--------------------------------------------------------------------------
|
| صندوق وارد للتحويلات اليدوية. اللي بينتظر قرار بيتصدّر القائمة
| عشان يكون واضح شو مطلوب.
|
| ListPaymentsRequest بيقبل خمس حالات، بس اللي بينكتب فعلياً تلاتة:
| 'pending' عند الإنشاء، 'paid' من verify()، و'failed' من reject().
| ما عرضنا cancelled و refunded — خيارات بترجّع صفر دايماً.
|
*/

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Awaiting review' },
  { value: 'paid', label: 'Verified' },
  { value: 'failed', label: 'Rejected or failed' },
] as const

const METHODS = [
  { value: 'cash', label: 'Cash' },
  { value: 'bank_transfer', label: 'Bank transfer' },
  { value: 'cliq', label: 'CliQ' },
  { value: 'visa', label: 'Visa' },
] as const

export default function PaymentsPage() {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [method, setMethod] = useState('')
  const [page, setPage] = useState(1)

  const [reviewing, setReviewing] = useState<number | null>(null)

  const debouncedSearch = useDebounced(search)

  const query = useQuery({
    queryKey: ['payments', { search: debouncedSearch, status, method, page }],
    queryFn: () =>
      listPayments({
        search: debouncedSearch || undefined,
        status: status || undefined,
        payment_method: method || undefined,
        page,
        per_page: 20,
      }),
  })

  const filtered = search !== '' || status !== '' || method !== ''

  const awaiting = query.data?.items.filter((p) => p.actions.can_verify).length ?? 0

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-5">
        <h1 className="text-3xl text-charcoal">Payments</h1>
        <p className="mt-1 text-sm text-muted">
          {awaiting > 0
            ? `${awaiting} on this page ${awaiting === 1 ? 'is' : 'are'} waiting for you to confirm the money arrived.`
            : 'Transfers clients say they have sent, and what you decided about them.'}
        </p>
      </header>

      {/* ---------------------------------------------- filters */}
      <div className="mb-5 space-y-3">
        <div className="flex flex-wrap items-center gap-3">
          <div className="min-w-[240px] flex-1">
            <Input
              placeholder="Search client, plan or reference…"
              value={search}
              onChange={(e) => {
                setSearch(e.target.value)
                setPage(1)
              }}
            />
          </div>

          <div className="flex flex-wrap gap-1.5">
            {STATUS_FILTERS.map((filter) => (
              <button
                key={filter.value}
                type="button"
                onClick={() => {
                  setStatus(filter.value)
                  setPage(1)
                }}
                aria-pressed={status === filter.value}
                className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                  status === filter.value
                    ? 'border-charcoal bg-charcoal text-ivory'
                    : 'border-line bg-surface text-muted hover:bg-sand/50 hover:text-charcoal'
                }`}
              >
                {filter.label}
              </button>
            ))}
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <label className="flex items-center gap-2 text-xs text-muted">
            Method
            <select
              value={method}
              onChange={(e) => {
                setMethod(e.target.value)
                setPage(1)
              }}
              className="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
            >
              <option value="">Any</option>
              {METHODS.map((m) => (
                <option key={m.value} value={m.value}>
                  {m.label}
                </option>
              ))}
            </select>
          </label>

          {filtered && (
            <button
              type="button"
              onClick={() => {
                setSearch('')
                setStatus('')
                setMethod('')
                setPage(1)
              }}
              className="text-xs text-muted underline underline-offset-4 hover:text-charcoal"
            >
              Clear filters
            </button>
          )}
        </div>
      </div>

      {/* ---------------------------------------------- table */}
      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton cols={6} />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.items.length === 0 ? (
          <EmptyState
            title={filtered ? 'Nothing matches' : 'No payments yet'}
            hint={
              filtered
                ? 'Try a different search or clear the filters.'
                : 'Payments appear here once a client submits one against an order.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[920px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Payment</th>
                  <th className="px-6 py-3 font-normal">Client</th>
                  <th className="px-6 py-3 font-normal">Plan</th>
                  <th className="px-6 py-3 font-normal">Method</th>
                  <th className="px-6 py-3 text-right font-normal">Amount</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 text-right font-normal">&nbsp;</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((payment) => (
                  <Row
                    key={payment.id}
                    payment={payment}
                    onReview={() => setReviewing(payment.id)}
                  />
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
            <Button
              variant="secondary"
              disabled={page <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              Previous
            </Button>
            <Button
              variant="secondary"
              disabled={page >= query.data.lastPage}
              onClick={() => setPage((p) => p + 1)}
            >
              Next
            </Button>
          </div>
        </div>
      )}

      {reviewing !== null && (
        <PaymentReview paymentId={reviewing} onClose={() => setReviewing(null)} />
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Row({ payment, onReview }: { payment: Payment; onReview: () => void }) {
  const needsAction = payment.actions.can_verify

  return (
    <tr className={`align-top ${needsAction ? 'bg-warning/[0.06]' : 'hover:bg-sand/20'}`}>
      <td className="px-6 py-4">
        <p className="text-charcoal tabular-nums">#{payment.id}</p>
        <p
          className="mt-0.5 text-xs whitespace-nowrap text-muted"
          title={formatDateTime(payment.created_at)}
        >
          {relativeTime(payment.created_at)}
        </p>
      </td>

      <td className="px-6 py-4">
        <p className="text-charcoal">{payment.client.name ?? '—'}</p>
        <p className="mt-0.5 truncate text-xs text-muted">{payment.client.email ?? ''}</p>
      </td>

      <td className="px-6 py-4">
        <p className="text-charcoal">{payment.plan.name ?? '—'}</p>
        {payment.order.billing_period && (
          <p className="mt-0.5 text-xs text-muted">{payment.order.billing_period}</p>
        )}

        {/* تجديد صالون قائم — بيمدّد اشتراكه، مش صالون جديد. */}
        {isRenewal(payment) && (
          <div className="mt-1.5">
            <RenewalBadge payment={payment} />
            {payment.order.previous_plan && payment.order.previous_plan !== payment.plan.name && (
              <p className="mt-1 text-xs text-muted">from {payment.order.previous_plan}</p>
            )}
          </div>
        )}
      </td>

      <td className="px-6 py-4">
        <p className="text-charcoal capitalize">{payment.payment_method.replace(/_/g, ' ')}</p>
        {payment.transaction_reference && (
          <p className="mt-0.5 truncate text-xs text-muted">{payment.transaction_reference}</p>
        )}
      </td>

      <td className="px-6 py-4 text-right whitespace-nowrap text-charcoal tabular-nums">
        {money(payment.amount)}
      </td>

      <td className="px-6 py-4">
        <StatusPill payment={payment} />
      </td>

      <td className="px-6 py-4">
        <div className="flex justify-end">
          <Button variant={needsAction ? 'primary' : 'secondary'} onClick={onReview}>
            {needsAction ? 'Review' : 'View'}
          </Button>
        </div>
      </td>
    </tr>
  )
}
