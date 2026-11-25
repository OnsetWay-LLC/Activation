import { useMemo, type ReactNode } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Button, Card } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime } from '@/lib/date'
import { money } from '@/lib/money'
import { showTenant, type SubscriptionHistoryEntry, type TenantDetails as TenantDetailsData } from './api'
import { StatusPill } from './StatusPill'

/*
|--------------------------------------------------------------------------
| Tenant Details
|--------------------------------------------------------------------------
|
| بيانات المستأجر عند خدمة التفعيل: المالك، المنتج، الاشتراك، الباقة،
| الدفعات والسجل. الفروع والمستخدمين عند المنتج نفسه — مش هون.
|
| أعمدة الدفعات صفوف خام، فمنعرضها كجدول مبني من مفاتيح الصف نفسه.
|
*/

const PREFERRED_COLUMNS = [
  'id',
  'name',
  'title',
  'email',
  'phone',
  'code',
  'branch_id',
  'role',
  'status',
  'is_active',
  'created_at',
]

const MAX_COLUMNS = 5
const MAX_ROWS = 8

export function TenantDetails({
  tenantId,
  onClose,
}: {
  tenantId: string
  onClose: () => void
}) {
  const query = useQuery({
    queryKey: ['tenant', tenantId],
    queryFn: () => showTenant(tenantId),
  })

  const tenant = query.data

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-4xl flex-col overflow-hidden">
        <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
          <div className="min-w-0">
            <div className="flex flex-wrap items-center gap-3">
              <h2 className="font-display text-xl text-charcoal">
                {tenant?.name ?? 'Customer'}
              </h2>
              {tenant && <StatusPill status={tenant.status} />}
            </div>
            <p className="mt-0.5 text-xs text-muted">{tenant?.code ?? tenantId}</p>
          </div>

          <Button type="button" variant="ghost" onClick={onClose}>
            Close
          </Button>
        </header>

        {query.isPending ? (
          <div className="px-7 py-24 text-center text-sm text-greige">
            Loading…
          </div>
        ) : query.isError || !tenant ? (
          <div className="px-7 py-20 text-center">
            <p className="text-sm text-danger">{errorMessage(query.error)}</p>
          </div>
        ) : (
          <div className="min-h-0 flex-1 overflow-y-auto px-7 py-6">
            <div className="grid gap-5 sm:grid-cols-3">
              <Panel title="Owner">
                {tenant.owner ? (
                  <>
                    <Fact label="Name" value={tenant.owner.name} />
                    <Fact label="Email" value={tenant.owner.email} />
                    <Fact label="Phone" value={tenant.owner.phone ?? '—'} />
                  </>
                ) : (
                  <p className="text-xs text-greige">No owner on record.</p>
                )}
              </Panel>

              <Panel title="Subscription">
                {tenant.subscription ? (
                  <>
                    <Fact label="Status" value={tenant.subscription.status.replace(/_/g, ' ')} />
                    <Fact label="Term" value={tenant.subscription.billing_period ?? '—'} />
                    <Fact
                      label="Expires"
                      value={formatDateTime(tenant.subscription.expires_at)}
                    />
                    <Fact label="Renewed" value={formatDateTime(tenant.subscription.last_renewed_at)} />
                    <Fact label="Users" value={String(tenant.subscription.user_limit ?? '—')} />
                    <Fact label="Branches" value={String(tenant.subscription.branch_limit ?? '—')} />
                    <Fact label="Warehouses" value={String(tenant.subscription.warehouse_limit ?? '—')} />

                    {/* تخفيض مدفوع بيستنّى آخر الفترة المدفوعة. */}
                    {tenant.subscription.pending_change && (
                      <div className="mt-2 rounded-md border border-warning/30 bg-warning/10 px-2.5 py-1.5 text-[11px] leading-relaxed text-warning">
                        Downgrade to {tenant.subscription.pending_change.plan ?? 'another plan'} on{' '}
                        {formatDateTime(tenant.subscription.pending_change.effective_at)}
                      </div>
                    )}
                  </>
                ) : (
                  <p className="text-xs text-greige">No subscription linked.</p>
                )}
              </Panel>

              <Panel title="Plan">
                {tenant.plan ? (
                  <>
                    <Fact label="Name" value={tenant.plan.name} />
                    <Fact label="Per user" value={money(tenant.plan.price_per_user)} />
                    <Fact label="Per branch" value={money(tenant.plan.price_per_branch)} />
                    <Fact label="Active" value={tenant.plan.is_active ? 'Yes' : 'No'} />
                  </>
                ) : (
                  <p className="text-xs text-greige">No plan linked.</p>
                )}
              </Panel>
            </div>

            {/* ---------------------------------------- product */}
            <div className="mt-5 grid gap-5 sm:grid-cols-2">
              <Panel title="Product">
                {tenant.product ? (
                  <>
                    <Fact label="Product" value={tenant.product.name} />
                    <Fact label="Code" value={tenant.product.code} />
                    <Fact label="Reference" value={tenant.external_ref ?? '—'} />
                  </>
                ) : (
                  <p className="text-xs text-greige">No product linked.</p>
                )}
              </Panel>

              <Panel title="Lifecycle">
                {Object.entries(tenant.lifecycle).map(([key, value]) => (
                  <Fact
                    key={key}
                    label={key.replace(/_/g, ' ')}
                    value={value ? formatDateTime(value) : '—'}
                  />
                ))}
              </Panel>
            </div>

            {/* ---------------------------------------- subscription history */}
            {tenant.subscription && (
              <SubscriptionHistory entries={tenant.subscription.history ?? []} plan={tenant.plan} />
            )}

            <RawTable
              title="Payments"
              total={tenant.payments.total}
              rows={tenant.payments.data}
              emptyHint="No payments linked to this customer."
              money={['amount']}
            />
          </div>
        )}

        <footer className="flex shrink-0 justify-end border-t border-line px-7 py-4">
          <Button variant="secondary" onClick={onClose}>
            Done
          </Button>
        </footer>
      </Card>
    </div>
  )
}

/* ------------------------------------------------------------------ */

const ACTION_LABEL: Record<string, string> = {
  renewed: 'Renewed',
  upgraded: 'Upgraded',
  downgrade_scheduled: 'Downgrade scheduled',
  downgraded: 'Downgraded',
}

const ACTION_TONE: Record<string, string> = {
  upgraded: 'bg-success',
  downgraded: 'bg-warning',
  downgrade_scheduled: 'bg-warning/60',
  renewed: 'bg-mocha',
}

/*
| سجل الاشتراك: تجديد · ترقية · تخفيض مجدول · تخفيض (مع عدد الموقوف).
| الخطط بتوصل بأرقامها بس — منعرض اسم الخطة الحالية لما يطابق، وإلا #id.
*/
function SubscriptionHistory({
  entries,
  plan,
}: {
  entries: SubscriptionHistoryEntry[]
  plan: TenantDetailsData['plan']
}) {
  const planName = (id: number | null) => (id === null ? '—' : plan && plan.id === id ? plan.name : `plan #${id}`)
  const counts = (v: SubscriptionHistoryEntry['new_limits']) =>
    v
      ? (['users', 'branches', 'warehouses'] as const)
          .filter((k) => v[k] !== undefined && v[k] !== null)
          .map((k) => `${v[k]} ${k}`)
          .join(' · ')
      : ''

  return (
    <section className="mt-6">
      <div className="mb-2.5 flex items-baseline justify-between gap-3">
        <h3 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">Subscription history</h3>
        <span className="text-xs text-greige tabular-nums">{entries.length.toLocaleString()}</span>
      </div>

      {entries.length === 0 ? (
        <p className="rounded-lg border border-line bg-sand-50 px-3.5 py-3 text-xs text-greige">
          No renewals or plan changes yet.
        </p>
      ) : (
        <ol className="divide-y divide-line rounded-lg border border-line bg-surface">
          {entries.map((entry, index) => {
            const paused = entry.deactivated
            /* بس الأنواع اللي انوقف منها فعلاً. */
            const pausedText = paused
              ? counts(Object.fromEntries(Object.entries(paused).filter(([, n]) => (n ?? 0) > 0)))
              : ''
            const anyPaused = paused ? Object.values(paused).some((n) => (n ?? 0) > 0) : false

            return (
              <li key={index} className="flex items-start gap-3 px-3.5 py-2.5 text-xs">
                <span aria-hidden className={`mt-1.5 size-2 shrink-0 rounded-full ${ACTION_TONE[entry.action] ?? 'bg-greige'}`} />
                <div className="min-w-0 flex-1">
                  <p className="text-charcoal">
                    <span className="font-medium">{ACTION_LABEL[entry.action] ?? entry.action.replace(/_/g, ' ')}</span>
                    {entry.action === 'renewed'
                      ? ` · ${entry.to_plan ?? planName(entry.to_plan_id)}`
                      : ` · ${entry.from_plan ?? planName(entry.from_plan_id)} → ${entry.to_plan ?? planName(entry.to_plan_id)}`}
                  </p>
                  <p className="mt-0.5 text-muted">
                    {formatDateTime(entry.at)}
                    {entry.action === 'downgrade_scheduled' && entry.effective_at && ` · takes effect ${formatDateTime(entry.effective_at)}`}
                    {entry.new_limits && ` · limits ${counts(entry.new_limits)}`}
                  </p>
                  {entry.action === 'downgraded' && paused && (
                    <p className={`mt-0.5 ${anyPaused ? 'text-warning' : 'text-greige'}`}>
                      {anyPaused ? `Paused: ${pausedText}` : 'Nothing needed pausing'}
                    </p>
                  )}
                </div>
              </li>
            )
          })}
        </ol>
      )}
    </section>
  )
}

function RawTable({
  title,
  total,
  rows,
  emptyHint,
  money: moneyKeys = [],
}: {
  title: string
  total: number
  rows: Array<Record<string, unknown>>
  emptyHint: string
  money?: string[]
}) {
  /*
  | الأعمدة مشتقّة من الصف نفسه: منقدّم المفاتيح الشائعة، وبعدين
  | منكمّل من الباقي. محدودة بخمسة عشان الجدول يضل مقروء داخل نافذة.
  */
  const columns = useMemo(() => {
    if (rows.length === 0) return []

    const keys = Object.keys(rows[0])
    const preferred = PREFERRED_COLUMNS.filter((key) => keys.includes(key))
    const rest = keys.filter((key) => !preferred.includes(key))

    return [...preferred, ...rest].slice(0, MAX_COLUMNS)
  }, [rows])

  return (
    <section className="mt-6">
      <div className="mb-2.5 flex items-baseline justify-between gap-3">
        <h3 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">{title}</h3>
        <span className="text-xs text-greige tabular-nums">{total.toLocaleString()}</span>
      </div>

      {rows.length === 0 ? (
        <p className="rounded-lg border border-line bg-sand-50 px-3.5 py-3 text-xs text-greige">
          {emptyHint}
        </p>
      ) : (
        <>
          <div className="overflow-x-auto rounded-lg border border-line">
            <table className="w-full text-left text-xs">
              <thead>
                <tr className="border-b border-line bg-sand-50 text-[11px] font-medium tracking-wide text-muted uppercase">
                  {columns.map((column) => (
                    <th key={column} className="px-3.5 py-2 font-medium whitespace-nowrap">
                      {column.replace(/_/g, ' ')}
                    </th>
                  ))}
                </tr>
              </thead>

              <tbody className="divide-y divide-line bg-surface">
                {rows.slice(0, MAX_ROWS).map((row, index) => (
                  <tr key={index}>
                    {columns.map((column) => (
                      <td key={column} className="px-3.5 py-2 align-top">
                        <Cell value={row[column]} asMoney={moneyKeys.includes(column)} />
                      </td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/*
            حد الصفوف معلن مش صامت — القطع الصامت بيقرأ كأنه "هاد كل شي".
          */}
          {rows.length > MAX_ROWS && (
            <p className="mt-1.5 text-[11px] font-medium text-greige">
              Showing the first {MAX_ROWS} of {rows.length}.
            </p>
          )}
        </>
      )}
    </section>
  )
}

function Cell({ value, asMoney }: { value: unknown; asMoney: boolean }): ReactNode {
  if (value === null || value === undefined || value === '') {
    return <span className="text-greige">—</span>
  }

  if (typeof value === 'boolean') return <span className="text-charcoal">{value ? 'Yes' : 'No'}</span>

  if (asMoney) return <span className="text-charcoal tabular-nums">{money(value as string)}</span>

  if (typeof value === 'object') {
    return <code className="text-[11px] text-muted">{JSON.stringify(value)}</code>
  }

  const text = String(value)

  if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(text)) {
    return <span className="whitespace-nowrap text-charcoal">{formatDateTime(text)}</span>
  }

  return <span className="break-words text-charcoal">{text}</span>
}

function Panel({ title, children }: { title: string; children: ReactNode }) {
  return (
    <div className="rounded-lg border border-line bg-sand-50/60 px-4 py-3.5">
      <p className="text-[11px] font-medium tracking-[0.16em] text-muted uppercase">{title}</p>
      <dl className="mt-2.5 space-y-1.5 text-xs">{children}</dl>
    </div>
  )
}

function Fact({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="shrink-0 text-muted capitalize">{label}</dt>
      <dd className="min-w-0 truncate text-right text-charcoal" title={value}>
        {value}
      </dd>
    </div>
  )
}

/** تنسيق محلي — تفاصيل المستأجر بترجّع بايتات خام بلا نص منسّق. */
