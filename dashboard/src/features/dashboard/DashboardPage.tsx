import { useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { Card, ErrorState } from '@/components/ui'
import { api, errorMessage, unwrap } from '@/lib/api'
import { DonutChart, formatMoney, RevenueChart } from './charts'
import type { Activity, DashboardOverview } from './types'

async function fetchOverview(): Promise<DashboardOverview> {
  const { data } = await api.get('/admin/dashboard/overview')
  return unwrap<DashboardOverview>(data)
}

/* ------------------------------------------------------------------ */

export default function DashboardPage() {
  const query = useQuery({
    queryKey: ['dashboard-overview'],
    queryFn: fetchOverview,
    staleTime: 60_000,
  })

  if (query.isPending) return <DashboardSkeleton />

  if (query.isError) {
    return (
      <div className="mx-auto max-w-[1180px] px-6 py-9">
        <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
      </div>
    )
  }

  const { summary, subscription_status, tenants_overview, revenue_overview, recent_activities } =
    query.data

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-7">
        <h1 className="text-3xl text-charcoal">Overview</h1>
        <p className="mt-1.5 text-sm text-muted">
          How Onset Way is performing across products, customers and revenue.
        </p>
      </header>

      {/* ---------------------------------------------- summary tiles */}
      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatTile
          label="Customers"
          value={summary.tenants.total.toLocaleString()}
          growth={summary.tenants.growth_percent}
        />
        <StatTile
          label="Clients"
          value={summary.registration_users.total.toLocaleString()}
          growth={summary.registration_users.growth_percent}
        />
        <StatTile
          label="Revenue"
          value={formatMoney(summary.payments.total_revenue)}
          growth={summary.payments.growth_percent}
        />
        <StatTile
          label="Active subscriptions"
          value={summary.active_subscriptions.total.toLocaleString()}
          growth={summary.active_subscriptions.growth_percent}
        />
      </div>

      {/* ---------------------------------------------- revenue */}
      <div className="mt-5 grid gap-5 lg:grid-cols-[1.55fr_1fr]">
        <Panel
          title="Revenue"
          hint={revenue_overview.period.replace(/_/g, ' ')}
        >
          <RevenueChart data={revenue_overview.data} />
        </Panel>

        <Panel title="Subscriptions">
          <DonutChart
            centerValue={subscription_status.total}
            centerLabel="Total"
            segments={[
              {
                label: 'Active',
                value: subscription_status.active,
                color: 'var(--color-success)',
              },
              {
                label: 'Expiring soon',
                value: subscription_status.expiring_soon,
                color: 'var(--color-warning)',
              },
              {
                label: 'Expired',
                value: subscription_status.expired,
                color: 'var(--color-greige)',
              },
            ]}
          />
        </Panel>
      </div>

      {/* ---------------------------------------------- tenants + activity */}
      <div className="mt-5 grid gap-5 lg:grid-cols-[1fr_1.55fr]">
        <Panel title="Customer status">
          <ul className="space-y-3">
            <StatusRow
              label="Active"
              value={tenants_overview.active}
              total={tenants_overview.total}
              color="var(--color-success)"
            />
            <StatusRow
              label="Provisioning"
              value={tenants_overview.provisioning}
              total={tenants_overview.total}
              color="var(--color-warning)"
            />
            <StatusRow
              label="Failed"
              value={tenants_overview.failed}
              total={tenants_overview.total}
              color="var(--color-danger)"
            />
            {/*
              'suspended' مش معروضة عن قصد: ما في كود في الباك إند بيكتبها
              على tenants.status، فبتضل صفر دايماً. صف ثابت على الصفر بيوحي
              إنه "ما في صالون موقوف" بدل "الإيقاف مش موجود".
            */}
          </ul>
        </Panel>

        <Panel title="Recent activity">
          {recent_activities.length === 0 ? (
            <p className="py-10 text-center text-sm text-greige">Nothing has happened yet.</p>
          ) : (
            <ul className="divide-y divide-line">
              {recent_activities.map((activity) => (
                <ActivityRow
                  key={`${activity.type}-${activity.reference_id}-${activity.occurred_at}`}
                  activity={activity}
                />
              ))}
            </ul>
          )}
        </Panel>
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */
/* Pieces                                                              */
/* ------------------------------------------------------------------ */

function Panel({
  title,
  hint,
  children,
}: {
  title: string
  hint?: string
  children: ReactNode
}) {
  return (
    <Card className="p-6">
      <div className="mb-5 flex items-baseline justify-between gap-3">
        <h2 className="text-lg text-charcoal">{title}</h2>
        {hint && <span className="text-[11px] text-greige capitalize">{hint}</span>}
      </div>
      {children}
    </Card>
  )
}

function StatTile({
  label,
  value,
  growth,
}: {
  label: string
  value: string
  growth: number
}) {
  /*
  | صفر ليس صعوداً ولا هبوطاً. عرضه بسهم أخضر "+0%" بيوحي بنمو
  | ما صار، وهاد تضليل مش تجميل.
  */
  const flat = growth === 0
  const up = growth > 0

  return (
    <Card className="p-5">
      <p className="text-[11px] tracking-[0.14em] text-greige uppercase">{label}</p>
      <p className="mt-2.5 font-display text-2xl break-words text-charcoal">{value}</p>

      <p
        className={`mt-2 flex items-center gap-1 text-xs ${
          flat ? 'text-greige' : up ? 'text-success' : 'text-danger'
        }`}
      >
        {!flat && (
          <svg viewBox="0 0 12 12" className="size-3" fill="none" stroke="currentColor" strokeWidth={1.6} aria-hidden>
            <path
              d={up ? 'M6 9.5V2.5M6 2.5 2.8 5.7M6 2.5l3.2 3.2' : 'M6 2.5v7M6 9.5 2.8 6.3M6 9.5l3.2-3.2'}
              strokeLinecap="round"
              strokeLinejoin="round"
            />
          </svg>
        )}
        {flat ? 'No change' : `${Math.abs(growth)}% vs last month`}
      </p>
    </Card>
  )
}

function StatusRow({
  label,
  value,
  total,
  color,
}: {
  label: string
  value: number
  total: number
  color: string
}) {
  const percent = total > 0 ? (value / total) * 100 : 0

  return (
    <li>
      <div className="mb-1.5 flex items-baseline justify-between text-sm">
        <span className="text-muted">{label}</span>
        <span className="text-charcoal tabular-nums">{value}</span>
      </div>
      <div className="h-1.5 overflow-hidden rounded-full bg-sand">
        <div
          className="h-full rounded-full transition-[width] duration-500"
          style={{ width: `${percent}%`, backgroundColor: color }}
        />
      </div>
    </li>
  )
}

const ACTIVITY_DOT: Record<Activity['type'], string> = {
  registration_created: 'var(--color-taupe)',
  payment_received: 'var(--color-success)',
  activation_completed: 'var(--color-mocha)',
  subscription_renewed: 'var(--color-warning)',
}

function ActivityRow({ activity }: { activity: Activity }) {
  const when = new Date(activity.occurred_at)
  const valid = !Number.isNaN(when.getTime())

  return (
    <li className="flex items-start gap-3 py-3.5 first:pt-0 last:pb-0">
      <span
        aria-hidden
        className="mt-1.5 size-2 shrink-0 rounded-full"
        style={{ backgroundColor: ACTIVITY_DOT[activity.type] ?? 'var(--color-greige)' }}
      />

      <div className="min-w-0 flex-1">
        <p className="text-sm text-charcoal">{activity.title}</p>
        {activity.description && (
          <p className="mt-0.5 truncate text-xs text-muted">{activity.description}</p>
        )}
      </div>

      <time
        dateTime={activity.occurred_at}
        className="shrink-0 text-xs whitespace-nowrap text-greige"
        title={valid ? when.toLocaleString() : undefined}
      >
        {valid ? when.toLocaleDateString(undefined, { day: '2-digit', month: 'short' }) : '—'}
      </time>
    </li>
  )
}

function DashboardSkeleton() {
  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <div className="mb-7 h-8 w-40 animate-pulse rounded bg-sand" />

      <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {Array.from({ length: 4 }).map((_, i) => (
          <Card key={i} className="p-5">
            <div className="h-3 w-20 animate-pulse rounded bg-sand" />
            <div className="mt-3 h-7 w-24 animate-pulse rounded bg-sand" />
            <div className="mt-3 h-3 w-28 animate-pulse rounded bg-sand" />
          </Card>
        ))}
      </div>

      <div className="mt-5 grid gap-5 lg:grid-cols-[1.55fr_1fr]">
        <Card className="h-[280px] animate-pulse bg-sand/40">{null}</Card>
        <Card className="h-[280px] animate-pulse bg-sand/40">{null}</Card>
      </div>
    </div>
  )
}
