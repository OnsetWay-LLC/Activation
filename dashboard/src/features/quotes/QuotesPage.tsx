import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime, relativeTime } from '@/lib/date'
import { money } from '@/lib/money'
import { useDebounced } from '@/lib/useDebounced'
import { listPlans } from '@/features/plans/api'
import { listQuotes } from './api'
import { QuoteReview } from './QuoteReview'
import { StatusPill } from './StatusPill'
import type { Quote } from './types'

/*
|--------------------------------------------------------------------------
| Quotes
|--------------------------------------------------------------------------
|
| طلبات تسعير مخصّص من العملاء. الجدول للمسح السريع، والقرار بينعمل
| في نافذة المراجعة لأنه محتاج سياق أكثر من صف.
|
| فلتر 'expired' مش معروض: ListQuotesRequest بيقبله، بس ما في كود في
| الباك إند بيكتب الحالة، و valid_until ما بينكتب أبداً. فالخيار
| بيرجّع صفر صفوف دايماً — خانة بتوعد بإشي مش موجود.
|
*/

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Awaiting price' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
] as const

const PERIODS = ['monthly', 'quarterly', 'yearly'] as const

const PER_PAGE = 15

export default function QuotesPage() {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [period, setPeriod] = useState('')
  const [planId, setPlanId] = useState('')
  const [page, setPage] = useState(1)

  const [reviewing, setReviewing] = useState<number | null>(null)

  const debouncedSearch = useDebounced(search)

  const query = useQuery({
    queryKey: ['quotes', { search: debouncedSearch, status, period, planId, page }],
    queryFn: () =>
      listQuotes({
        search: debouncedSearch || undefined,
        status: status || undefined,
        billing_period: period || undefined,
        plan_id: planId ? Number(planId) : undefined,
        page,
        per_page: PER_PAGE,
      }),
  })

  /*
  | قائمة الخطط لفلتر الخطة. الباك إند بيقبل plan_id رقم، فلازم
  | نجيب الأسماء من مكان تاني — بنعيد استعمال نقطة الخطط نفسها.
  */
  const plansQuery = useQuery({
    queryKey: ['plans', 1],
    queryFn: () => listPlans(1),
  })

  function resetPage<T>(setter: (value: T) => void) {
    return (value: T) => {
      setter(value)
      setPage(1)
    }
  }

  const filtered = search !== '' || status !== '' || period !== '' || planId !== ''

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-6">
        <h1 className="text-3xl text-charcoal">Quotes</h1>
        <p className="mt-1.5 text-sm text-muted">
          Custom pricing requests waiting on a number from you.
        </p>
      </header>

      {/* ---------------------------------------------- toolbar */}
      <div className="mb-5 space-y-3">
        <div className="flex flex-wrap items-center gap-3">
          <div className="min-w-[240px] flex-1">
            <Input
              placeholder="Search quote #, client or plan…"
              value={search}
              onChange={(e) => resetPage(setSearch)(e.target.value)}
            />
          </div>

          <div className="flex flex-wrap gap-1.5">
            {STATUS_FILTERS.map((filter) => (
              <button
                key={filter.value}
                type="button"
                onClick={() => resetPage(setStatus)(filter.value)}
                aria-pressed={status === filter.value}
                className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                  status === filter.value
                    ? 'border-charcoal bg-charcoal text-ivory'
                    : 'border-line bg-surface text-muted hover:bg-sand/50'
                }`}
              >
                {filter.label}
              </button>
            ))}
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <Select
            label="Billing period"
            value={period}
            onChange={resetPage(setPeriod)}
            options={PERIODS.map((p) => ({ value: p, label: p }))}
          />

          <Select
            label="Plan"
            value={planId}
            onChange={resetPage(setPlanId)}
            options={(plansQuery.data?.items ?? []).map((plan) => ({
              value: String(plan.id),
              label: plan.name,
            }))}
          />

          {filtered && (
            <button
              type="button"
              onClick={() => {
                setSearch('')
                setStatus('')
                setPeriod('')
                setPlanId('')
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
            title={filtered ? 'Nothing matches' : 'No quote requests yet'}
            hint={
              filtered
                ? 'Try a different search or clear the filters.'
                : 'Requests appear here when a client asks for custom pricing on a quote-enabled plan.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[940px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Quote</th>
                  <th className="px-6 py-3 font-normal">Client</th>
                  <th className="px-6 py-3 font-normal">Request</th>
                  <th className="px-6 py-3 text-right font-normal">Base</th>
                  <th className="px-6 py-3 text-right font-normal">Final</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 text-right font-normal">&nbsp;</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((quote) => (
                  <Row key={quote.id} quote={quote} onReview={() => setReviewing(quote.id)} />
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
        <QuoteReview quoteId={reviewing} onClose={() => setReviewing(null)} />
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Row({ quote, onReview }: { quote: Quote; onReview: () => void }) {
  return (
    <tr className="align-top hover:bg-sand/20">
      <td className="px-6 py-4">
        <p className="text-charcoal tabular-nums">#{quote.id}</p>
        <p
          className="mt-0.5 text-xs whitespace-nowrap text-muted"
          title={formatDateTime(quote.created_at)}
        >
          {relativeTime(quote.created_at)}
        </p>
      </td>

      <td className="px-6 py-4">
        <p className="text-charcoal">{quote.client.name ?? '—'}</p>
        <p className="mt-0.5 truncate text-xs text-muted">{quote.client.email ?? ''}</p>
      </td>

      <td className="px-6 py-4">
        <p className="text-charcoal">{quote.plan.name ?? '—'}</p>
        <p className="mt-0.5 text-xs text-muted">
          {quote.requested_users} {quote.requested_users === 1 ? 'user' : 'users'} ·{' '}
          {quote.requested_branches}{' '}
          {quote.requested_branches === 1 ? 'branch' : 'branches'} · {quote.billing_period}
        </p>
      </td>

      <td className="px-6 py-4 text-right whitespace-nowrap text-muted tabular-nums">
        {money(quote.pricing.base_price)}
      </td>

      <td className="px-6 py-4 text-right whitespace-nowrap tabular-nums">
        {quote.pricing.final_price ? (
          <span className="text-charcoal">{money(quote.pricing.final_price)}</span>
        ) : (
          <span className="text-greige">—</span>
        )}
      </td>

      <td className="px-6 py-4">
        <StatusPill status={quote.status} />
      </td>

      <td className="px-6 py-4">
        <div className="flex justify-end">
          <Button variant="secondary" onClick={onReview}>
            {quote.status === 'pending' ? 'Set price' : 'View'}
          </Button>
        </div>
      </td>
    </tr>
  )
}

function Select({
  label,
  value,
  onChange,
  options,
}: {
  label: string
  value: string
  onChange: (value: string) => void
  options: Array<{ value: string; label: string }>
}) {
  return (
    <label className="flex items-center gap-2 text-xs text-muted">
      {label}
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-charcoal capitalize focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
      >
        <option value="">Any</option>
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </label>
  )
}
