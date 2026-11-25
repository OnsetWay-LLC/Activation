import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDate, formatDateTime, relativeTime } from '@/lib/date'
import { money } from '@/lib/money'
import { useDebounced } from '@/lib/useDebounced'
import { listPlans } from '@/features/plans/api'
import { listSubscriptions, type Subscription, type SubscriptionStatus } from './api'

/*
|--------------------------------------------------------------------------
| Subscriptions
|--------------------------------------------------------------------------
|
| قراءة فقط — ما في إلا GET واحد في الباك إند. الاشتراك بينشأ من
| تأكيد الدفعة، وبيتحرّك من مسار التفعيل ومن الأوامر المجدولة.
|
| الصف بيتوسّع في مكانه بدل نافذة: ما في نقطة show، يعني كل تفاصيل
| الاشتراك (الطلب، الدفعة، المستأجر) موجودة أصلاً في صف القائمة.
| طلب إضافي بنفس المحتوى ما إله معنى.
|
*/

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'pending_activation', label: 'Awaiting activation' },
  { value: 'active', label: 'Active' },
  { value: 'expired', label: 'Expired' },
  { value: 'cancelled', label: 'Cancelled' },
  /*
    معروضة لأن الباك إند بيقبلها، بس ما في كود بيكتبها حالياً —
    فبترجّع صفر صفوف لحد ما يتبنى إيقاف الاشتراكات.
  */
  { value: 'suspended', label: 'Suspended' },
] as const

const PERIODS = ['monthly', 'quarterly', 'yearly'] as const

const TONE: Record<SubscriptionStatus, string> = {
  pending_activation: 'border-warning/25 bg-warning/12 text-warning',
  active: 'border-success/25 bg-success/12 text-success',
  expired: 'border-greige/40 bg-soft-gray/40 text-muted',
  cancelled: 'border-danger/25 bg-danger/12 text-danger',
  suspended: 'border-greige/40 bg-soft-gray/40 text-muted',
}

const LABEL: Record<SubscriptionStatus, string> = {
  pending_activation: 'Awaiting activation',
  active: 'Active',
  expired: 'Expired',
  cancelled: 'Cancelled',
  suspended: 'Suspended',
}

/* عتبة "قرب ينتهي" مشتقّة في الواجهة — ما في حالة مخزّنة لها. */
const EXPIRING_DAYS = 30

export default function SubscriptionsPage() {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [period, setPeriod] = useState('')
  const [planId, setPlanId] = useState('')
  const [page, setPage] = useState(1)
  const [expanded, setExpanded] = useState<number | null>(null)

  const debouncedSearch = useDebounced(search)

  const query = useQuery({
    queryKey: ['subscriptions', { search: debouncedSearch, status, period, planId, page }],
    queryFn: () =>
      listSubscriptions({
        search: debouncedSearch || undefined,
        status: status || undefined,
        billing_period: period || undefined,
        plan_id: planId ? Number(planId) : undefined,
        page,
        per_page: 20,
      }),
  })

  const plansQuery = useQuery({
    queryKey: ['plans', 1],
    queryFn: () => listPlans(1),
    staleTime: 5 * 60_000,
  })

  const filtered = search !== '' || status !== '' || period !== '' || planId !== ''

  function change(setter: (value: string) => void) {
    return (value: string) => {
      setter(value)
      setPage(1)
      setExpanded(null)
    }
  }

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-5">
        <h1 className="text-3xl text-charcoal">Subscriptions</h1>
        <p className="mt-1 text-sm text-muted">
          Every customer that has paid, and where its subscription stands.
        </p>
      </header>

      {/* ---------------------------------------------- filters */}
      <div className="mb-5 space-y-3">
        <div className="flex flex-wrap items-center gap-3">
          <div className="min-w-[240px] flex-1">
            <Input
              placeholder="Search client, plan or customer…"
              value={search}
              onChange={(e) => change(setSearch)(e.target.value)}
            />
          </div>

          <div className="flex flex-wrap gap-1.5">
            {STATUS_FILTERS.map((filter) => (
              <button
                key={filter.value}
                type="button"
                onClick={() => change(setStatus)(filter.value)}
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
            Term
            <select
              value={period}
              onChange={(e) => change(setPeriod)(e.target.value)}
              className="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-charcoal capitalize focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
            >
              <option value="">Any</option>
              {PERIODS.map((p) => (
                <option key={p} value={p}>
                  {p}
                </option>
              ))}
            </select>
          </label>

          <label className="flex items-center gap-2 text-xs text-muted">
            Plan
            <select
              value={planId}
              onChange={(e) => change(setPlanId)(e.target.value)}
              className="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
            >
              <option value="">Any</option>
              {(plansQuery.data?.items ?? []).map((plan) => (
                <option key={plan.id} value={plan.id}>
                  {plan.name}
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
                setPeriod('')
                setPlanId('')
                setPage(1)
                setExpanded(null)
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
            title={filtered ? 'Nothing matches' : 'No subscriptions yet'}
            hint={
              filtered
                ? 'Try a different search or clear the filters.'
                : 'A subscription is created the moment you verify a payment.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[940px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Subscription</th>
                  <th className="px-6 py-3 font-normal">Client</th>
                  <th className="px-6 py-3 font-normal">Plan</th>
                  <th className="px-6 py-3 font-normal">Customer</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 font-normal">Expires</th>
                  <th className="px-6 py-3 text-right font-normal">&nbsp;</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((subscription) => (
                  <Row
                    key={subscription.id}
                    subscription={subscription}
                    expanded={expanded === subscription.id}
                    onToggle={() =>
                      setExpanded((current) =>
                        current === subscription.id ? null : subscription.id,
                      )
                    }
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
              onClick={() => {
                setPage((p) => Math.max(1, p - 1))
                setExpanded(null)
              }}
            >
              Previous
            </Button>
            <Button
              variant="secondary"
              disabled={page >= query.data.lastPage}
              onClick={() => {
                setPage((p) => p + 1)
                setExpanded(null)
              }}
            >
              Next
            </Button>
          </div>
        </div>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Row({
  subscription,
  expanded,
  onToggle,
}: {
  subscription: Subscription
  expanded: boolean
  onToggle: () => void
}) {
  /*
  | "قرب ينتهي" مشتقّ هون من expires_at. ما في حالة مخزّنة لها —
  | تقرير الاشتراكات عنده خيار expiring_soon بس نقطة القائمة لأ،
  | فالتمييز بصري فقط ومحسوب من التاريخ.
  */
  const remaining =
    subscription.status === 'active' && subscription.expires_at
      ? Math.ceil((new Date(subscription.expires_at).getTime() - Date.now()) / 86_400_000)
      : null

  const expiringSoon = remaining !== null && remaining >= 0 && remaining <= EXPIRING_DAYS

  return (
    <>
      <tr className={`align-top ${expanded ? 'bg-sand/25' : 'hover:bg-sand/20'}`}>
        <td className="px-6 py-4">
          <p className="text-charcoal tabular-nums">#{subscription.id}</p>
          <p
            className="mt-0.5 text-xs whitespace-nowrap text-muted"
            title={formatDateTime(subscription.created_at)}
          >
            {relativeTime(subscription.created_at)}
          </p>
        </td>

        <td className="px-6 py-4">
          <p className="text-charcoal">{subscription.client.name ?? '—'}</p>
          <p className="mt-0.5 truncate text-xs text-muted">{subscription.client.email ?? ''}</p>
        </td>

        <td className="px-6 py-4">
          <p className="text-charcoal">{subscription.plan.name ?? '—'}</p>
          <p className="mt-0.5 text-xs text-muted">
            {subscription.billing_period ?? '—'} · {subscription.limits.users ?? '—'} users ·{' '}
            {subscription.limits.branches ?? '—'} branches
          </p>
        </td>

        <td className="px-6 py-4">
          {subscription.tenant ? (
            <>
              <p className="text-charcoal">{subscription.tenant.business_name ?? '—'}</p>
              <p className="mt-0.5 text-xs text-muted">{subscription.tenant.code ?? ''}</p>
            </>
          ) : (
            /*
              المستأجر بينشأ بعد ما يفتح العميل رابط التفعيل، فغيابه
              حالة طبيعية مش نقص بيانات.
            */
            <span className="text-xs text-greige">Not provisioned yet</span>
          )}
        </td>

        <td className="px-6 py-4">
          <span
            className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${
              TONE[subscription.status]
            }`}
          >
            {LABEL[subscription.status]}
          </span>

          {expiringSoon && (
            <p className="mt-1 text-[11px] font-medium text-warning">
              {remaining === 0 ? 'Ends today' : `${remaining} days left`}
            </p>
          )}
        </td>

        <td className="px-6 py-4 whitespace-nowrap">
          <span className="text-charcoal" title={formatDateTime(subscription.expires_at)}>
            {formatDate(subscription.expires_at)}
          </span>
        </td>

        <td className="px-6 py-4">
          <div className="flex justify-end">
            <Button variant="ghost" onClick={onToggle} aria-expanded={expanded}>
              {expanded ? 'Hide' : 'Details'}
            </Button>
          </div>
        </td>
      </tr>

      {expanded && (
        <tr className="bg-sand/25">
          <td colSpan={7} className="px-6 pt-1 pb-5">
            <div className="grid gap-5 sm:grid-cols-3">
              <Panel title="Term">
                <Fact label="Starts" value={formatDateTime(subscription.starts_at)} />
                <Fact label="Expires" value={formatDateTime(subscription.expires_at)} />
                <Fact
                  label="Last renewed"
                  value={
                    subscription.last_renewed_at
                      ? formatDateTime(subscription.last_renewed_at)
                      : 'Never'
                  }
                />
              </Panel>

              <Panel title="Money">
                <Fact
                  label="Order"
                  value={subscription.order.id ? `#${subscription.order.id}` : '—'}
                />
                <Fact label="Order total" value={money(subscription.order.final_price)} />
                <Fact label="Paid" value={money(subscription.payment.amount)} />
                <Fact
                  label="Method"
                  value={subscription.payment.method?.replace(/_/g, ' ') ?? '—'}
                />
                <Fact
                  label="Paid on"
                  value={
                    subscription.payment.paid_at
                      ? formatDateTime(subscription.payment.paid_at)
                      : '—'
                  }
                />
              </Panel>

              <Panel title="Customer">
                {subscription.tenant ? (
                  <>
                    <Fact label="Name" value={subscription.tenant.business_name ?? '—'} />
                    <Fact label="Code" value={subscription.tenant.code ?? '—'} />
                    <Fact label="Status" value={subscription.tenant.status ?? '—'} />
                    <Fact label="Database" value={subscription.tenant.database_name ?? '—'} />
                  </>
                ) : (
                  <p className="text-xs text-greige">
                    Created once the client opens the activation link and setup finishes.
                  </p>
                )}
              </Panel>
            </div>
          </td>
        </tr>
      )}
    </>
  )
}

function Panel({ title, children }: { title: string; children: React.ReactNode }) {
  return (
    <div className="rounded-lg border border-line bg-surface px-4 py-3.5">
      <p className="text-[11px] font-medium tracking-[0.16em] text-muted uppercase">{title}</p>
      <dl className="mt-2.5 space-y-1.5 text-xs">{children}</dl>
    </div>
  )
}

function Fact({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="shrink-0 text-muted">{label}</dt>
      <dd className="min-w-0 truncate text-right text-charcoal capitalize" title={value}>
        {value}
      </dd>
    </div>
  )
}
