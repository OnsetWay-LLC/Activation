import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { deletePlan, listPlans, listTrashedPlans, restorePlan } from './api'
import { listProducts } from '@/features/products/api'
import { PlanCard } from './PlanCard'
import { PlanEditor } from './PlanEditor'
import { PERIOD_LABEL, type BillingPeriod, type Plan } from './types'

/*
|--------------------------------------------------------------------------
| Plans
|--------------------------------------------------------------------------
|
| شاشتان في وحدة: الخطط الحيّة، والمهملات (حذف ناعم). الباك إند
| بيرجّعهم من نقطتين منفصلتين، فكل تبويب استعلام مستقل.
|
| مبدّل مدة الفوترة فوق بيغيّر السعر المعروض في كل البطاقات مرة وحدة.
| الأسعار الثلاثة كلها جاية جاهزة مع كل خطة (pricing)، فالتبديل ما
| بيعمل أي طلب — عرض فقط.
|
*/

const PERIODS: BillingPeriod[] = ['monthly', 'quarterly', 'yearly']

export default function PlansPage() {
  const queryClient = useQueryClient()

  const [view, setView] = useState<'active' | 'trash'>('active')
  const [period, setPeriod] = useState<BillingPeriod>('monthly')
  const [page, setPage] = useState(1)
  const [productId, setProductId] = useState<number | null>(null)
  const productsQuery = useQuery({ queryKey: ['products'], queryFn: listProducts })

  const [editing, setEditing] = useState<number | 'new' | null>(null)
  const [confirmDelete, setConfirmDelete] = useState<Plan | null>(null)
  const [banner, setBanner] = useState<{ tone: 'ok' | 'bad'; text: string } | null>(null)

  const plansQuery = useQuery({
    queryKey: ['plans', page, productId],
    queryFn: () => listPlans(page, productId),
  })

  /*
  | المهملات بتتحمّل دايماً مش عند فتح التبويب بس — العدّاد على
  | التبويب هو اللي بيخلّي المستخدم يعرف إنه في إشي محذوف أصلاً.
  | شارة بتظهر بعد ما تفتح التبويب بتكون وصلت متأخرة.
  */
  const trashQuery = useQuery({
    queryKey: ['plans-trashed'],
    queryFn: () => listTrashedPlans(1),
  })

  const active = view === 'active' ? plansQuery : trashQuery

  const remove = useMutation({
    mutationFn: deletePlan,
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'Plan moved to trash. You can restore it from there.' })
      setConfirmDelete(null)
      void queryClient.invalidateQueries({ queryKey: ['plans'] })
      void queryClient.invalidateQueries({ queryKey: ['plans-trashed'] })
    },
    onError: (err) => {
      setBanner({ tone: 'bad', text: errorMessage(err) })
      setConfirmDelete(null)
    },
  })

  const restore = useMutation({
    mutationFn: restorePlan,
    onSuccess: (plan) => {
      setBanner({ tone: 'ok', text: `“${plan.name}” restored.` })
      void queryClient.invalidateQueries({ queryKey: ['plans'] })
      void queryClient.invalidateQueries({ queryKey: ['plans-trashed'] })
    },
    onError: (err) => setBanner({ tone: 'bad', text: errorMessage(err) }),
  })

  return (
    <div className="relative mx-auto max-w-[1180px] px-6 py-9">
      {/*
        بقع ضوء محيطة خلف الشبكة. البطاقات زجاجية — يعني شفافة مع ضباب
        خلفي — وبلا شي وراها الشفافية ما بتعمل إشي: سطح شبه شفاف فوق
        لون مصمت بيطلع نفس اللون المصمت.

        كلها زخرفة: aria-hidden و pointer-events-none، وما بتعترض ولا نقرة.
      */}
      <div aria-hidden className="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <span className="absolute -top-24 -left-20 size-[420px] rounded-full bg-mocha/[0.13] blur-[90px]" />
        <span className="absolute top-40 right-0 size-[380px] rounded-full bg-taupe/[0.16] blur-[90px]" />
        <span className="absolute bottom-0 left-1/3 size-[460px] rounded-full bg-success/[0.08] blur-[110px]" />
      </div>

      <header className="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl text-charcoal">Plans</h1>
          <p className="mt-1.5 text-sm text-muted">
            What a customer gets in each product, and what it pays for it.
          </p>
        </div>

        <Button onClick={() => setEditing('new')}>New plan</Button>
      </header>

      {/* ---------------------------------------------- toolbar */}
      <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-1">
          <Tab active={view === 'active'} onClick={() => setView('active')}>
            Active plans
            <Count value={plansQuery.data?.total} />
          </Tab>
          <Tab active={view === 'trash'} onClick={() => setView('trash')}>
            Trash
            <Count value={trashQuery.data?.total} />
          </Tab>
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <select
            aria-label="Product"
            value={productId ?? ''}
            onChange={(e) => {
              setProductId(e.target.value === '' ? null : Number(e.target.value))
              setPage(1)
            }}
            className="rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal"
          >
            <option value="">All products</option>
            {(productsQuery.data ?? []).map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </select>
          <PeriodSwitch value={period} onChange={setPeriod} />
        </div>
      </div>

      {banner && (
        <div
          role="status"
          className={`mb-5 flex items-start justify-between gap-4 rounded-lg border px-4 py-3 text-sm ${
            banner.tone === 'ok'
              ? 'border-success/25 bg-success/10 text-success'
              : 'border-danger/25 bg-danger/10 text-danger'
          }`}
        >
          <span>{banner.text}</span>
          <button onClick={() => setBanner(null)} className="shrink-0 opacity-60 hover:opacity-100">
            Dismiss
          </button>
        </div>
      )}

      {/* ---------------------------------------------- grid */}
      {active.isPending ? (
        <CardsSkeleton />
      ) : active.isError ? (
        <Card>
          <ErrorState message={errorMessage(active.error)} onRetry={() => void active.refetch()} />
        </Card>
      ) : active.data.items.length === 0 ? (
        <Card>
          {view === 'active' ? (
            <EmptyState
              title="No plans yet"
              hint="Create one to start selling subscriptions."
            />
          ) : (
            <EmptyState title="Trash is empty" hint="Deleted plans will wait here." />
          )}
        </Card>
      ) : (
        <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
          {active.data.items.map((plan, index) => (
            <PlanCard
              key={plan.id}
              plan={plan}
              period={period}
              index={index}
              trashed={view === 'trash'}
              busy={restore.isPending && restore.variables === plan.id}
              onEdit={() => setEditing(plan.id)}
              onDelete={() => setConfirmDelete(plan)}
              onRestore={() => restore.mutate(plan.id)}
            />
          ))}
        </div>
      )}

      {/*
        الترقيم للتبويب النشط فقط. المهملات بتتحمّل صفحة وحدة —
        عشرين خطة محذوفة حالة نادرة، ولما تصير بتنحل بترقيم مستقل.
      */}
      {view === 'active' && plansQuery.data && plansQuery.data.lastPage > 1 && (
        <div className="mt-6 flex items-center justify-between text-sm text-muted">
          <span>
            Page {plansQuery.data.currentPage} of {plansQuery.data.lastPage} ·{' '}
            {plansQuery.data.total} total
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
              disabled={page >= plansQuery.data.lastPage}
              onClick={() => setPage((p) => p + 1)}
            >
              Next
            </Button>
          </div>
        </div>
      )}

      {view === 'trash' && trashQuery.data && trashQuery.data.total > 0 && (
        <p className="mt-6 text-xs text-greige">
          Deleted plans are purged permanently after two years.
        </p>
      )}

      {/* ---------------------------------------------- dialogs */}
      {editing !== null && (
        <PlanEditor planId={editing === 'new' ? null : editing} onClose={() => setEditing(null)} />
      )}

      {confirmDelete && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-charcoal/30 px-4 backdrop-blur-[2px]">
          <Card className="w-full max-w-md p-7">
            <h2 className="font-display text-xl text-charcoal">
              Delete “{confirmDelete.name}”?
            </h2>

            {/*
              الحذف ناعم: الخطة بتختفي من قوائم الاختيار بس الاشتراكات
              القائمة ما بتتأثر — الطلب بياخد نسخة من حدود وأسعار الخطة
              وقت الإنشاء، فما بيقرأها من هون لاحقاً.
            */}
            <p className="mt-2.5 text-sm text-muted">
              It moves to trash and stops being available for new subscriptions. Existing
              subscriptions keep the terms they were sold on, and you can restore the plan at any
              time.
            </p>

            <div className="mt-7 flex justify-end gap-3">
              <Button variant="secondary" onClick={() => setConfirmDelete(null)}>
                Cancel
              </Button>
              <Button
                loading={remove.isPending}
                onClick={() => remove.mutate(confirmDelete.id)}
                className="bg-danger hover:bg-danger/90"
              >
                Move to trash
              </Button>
            </div>
          </Card>
        </div>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Tab({
  active,
  onClick,
  children,
}: {
  active: boolean
  onClick: () => void
  children: React.ReactNode
}) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-current={active}
      className={`flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm transition-colors ${
        active ? 'bg-sand text-charcoal' : 'text-muted hover:bg-sand/50 hover:text-charcoal'
      }`}
    >
      {children}
    </button>
  )
}

function Count({ value }: { value?: number }) {
  if (value === undefined) return null

  return (
    <span className="rounded-full bg-surface/70 px-1.5 py-0.5 text-[11px] font-medium text-muted tabular-nums">
      {value}
    </span>
  )
}

/*
| مبدّل المدة. المؤشر عنصر واحد بينزلق بـ transform بدل ما كل زر
| يغيّر خلفيته — الانتقال بيبيّن العلاقة بين الحالتين، والحركة على
| الـ GPU بلا إعادة تخطيط.
*/
function PeriodSwitch({
  value,
  onChange,
}: {
  value: BillingPeriod
  onChange: (next: BillingPeriod) => void
}) {
  const index = PERIODS.indexOf(value)

  return (
    <div
      role="tablist"
      aria-label="Billing period"
      className="relative flex rounded-full border border-line bg-surface p-1"
    >
      <span
        aria-hidden
        className="absolute top-1 bottom-1 left-1 rounded-full bg-mocha transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
        style={{
          width: `calc((100% - 0.5rem) / ${PERIODS.length})`,
          transform: `translateX(${index * 100}%)`,
        }}
      />

      {PERIODS.map((item) => (
        <button
          key={item}
          type="button"
          role="tab"
          aria-selected={item === value}
          onClick={() => onChange(item)}
          className={`relative z-10 w-[96px] rounded-full py-1.5 text-xs tracking-wide transition-colors ${
            item === value ? 'text-white' : 'text-muted hover:text-charcoal'
          }`}
        >
          {PERIOD_LABEL[item]}
        </button>
      ))}
    </div>
  )
}

function CardsSkeleton() {
  return (
    <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
      {Array.from({ length: 3 }).map((_, i) => (
        <div
          key={i}
          className="h-[420px] animate-pulse rounded-[var(--radius-card)] border border-line bg-surface"
          style={{ animationDelay: `${i * 90}ms` }}
        />
      ))}
    </div>
  )
}
