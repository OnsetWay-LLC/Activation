import type { CSSProperties, ReactNode } from 'react'
import { Button } from '@/components/ui'
import { TiltCard } from '@/components/TiltCard'
import { BranchIcon, SprigIcon, TagIcon, UndoIcon, UsersIcon } from '@/components/icons'
import { amount, CURRENCY_CODE, money, percent, priceFor } from './pricing'
import { PERIOD_MONTHS, type BillingPeriod, type Plan } from './types'

/*
|--------------------------------------------------------------------------
| Plan Card
|--------------------------------------------------------------------------
|
| بطاقة بدل صف جدول عن قصد. الخطة مش سجل بيانات — هي عرض تسعير،
| وأهم رقم فيها (السعر) لازم يكون أكبر إشي بصرياً، والحدود والخصومات
| حواليه. جدول بعشرة أعمدة بيعطي كل الحقول نفس الوزن.
|
*/

const PERIOD_SUFFIX: Record<BillingPeriod, string> = {
  monthly: 'per month',
  quarterly: 'per quarter',
  yearly: 'per year',
}

export function PlanCard({
  plan,
  period,
  index,
  trashed = false,
  onEdit,
  onDelete,
  onRestore,
  busy = false,
}: {
  plan: Plan
  period: BillingPeriod
  index: number
  trashed?: boolean
  onEdit?: () => void
  onDelete?: () => void
  onRestore?: () => void
  busy?: boolean
}) {
  const months = PERIOD_MONTHS[period]

  const price = priceFor(plan.pricing, period)
  const baseMonthly = Number(plan.pricing?.base_monthly_price ?? 0)

  /*
  | السعر قبل خصم المدة = سعر الشهر × عدد الشهور. هاد بالضبط اللي
  | بيحسبه السيرفر قبل ما يطبّق النسبة، فالفرق بينه وبين price هو
  | التوفير الفعلي مش تقدير.
  */
  const listPrice = baseMonthly * months
  const saved = listPrice - price

  const discount = Number(
    period === 'monthly'
      ? plan.monthly_discount_percent
      : period === 'quarterly'
        ? plan.quarterly_discount_percent
        : plan.yearly_discount_percent,
  )

  const dimmed = trashed || !plan.is_active

  return (
    <TiltCard data-card style={{ '--card-index': index } as CSSProperties} className="h-full">
      <article
        className={
          'group relative flex h-full flex-col overflow-hidden rounded-[var(--radius-card)] border ' +
          'transition-[box-shadow,border-color] duration-300 ' +
          /*
            زجاج: سطح شبه شفاف + ضباب خلفي، فالأرضية بتبان من ورا
            البطاقة. الحدّ نصفه فاتح ونصفه خافت (border-t فاتح) عشان
            يوهم إن الحافة العليا بتلقط الضوء — هاد اللي بيعطي السماكة.
          */
          (dimmed
            ? 'border-dashed border-taupe/70 bg-sand-50/40 backdrop-blur-xl '
            : 'border-line/70 bg-surface/70 backdrop-blur-xl ' +
              'shadow-[0_1px_0_0_rgba(255,255,255,0.35)_inset,0_18px_44px_-26px_rgba(60,48,38,0.5)] ' +
              'hover:border-taupe/80 hover:shadow-[0_1px_0_0_rgba(255,255,255,0.45)_inset,0_28px_60px_-28px_rgba(60,48,38,0.65)] ')
        }
      >
      {/*
        شريط علوي رفيع — إشارة حالة صامتة: موكا للخطة الحيّة ورمادي
        للمعطّلة أو المحذوفة. بيشتغل مع الشارات تحت، مش بدالها، لأن
        اللون لحاله ما بينقرأ لأصحاب عمى الألوان.
      */}
      <span
        aria-hidden
        className={
          'absolute inset-x-0 top-0 h-[3px] ' +
          (dimmed
            ? 'bg-gradient-to-r from-greige/45 to-transparent'
            : 'bg-gradient-to-r from-mocha via-taupe to-transparent')
        }
      />

      {/*
        غصن الزيتون — نفس المحرّف الزخرفي المستخدم في شاشات الدخول.
        بجانب السعر لأن هديك المساحة فاضية أصلاً، وبشفافية واطية عشان
        يضل خلفية مش عنصر. aria-hidden و pointer-events-none: زخرفة
        بحتة، ما إلها أي معنى للقارئ الصوتي ولا بتعترض النقر.
      */}
      <SprigIcon
        className={
          'pointer-events-none absolute -right-7 -bottom-6 size-44 rotate-[14deg] ' +
          'transition-opacity duration-500 ' +
          (dimmed
            ? 'text-greige opacity-[0.07]'
            : 'text-taupe opacity-[0.14] group-hover:opacity-[0.26]')
        }
      />

      <div className="relative flex flex-1 flex-col p-6 pt-7">
        {/* ------------------------------------------------ identity */}
        <div className="flex items-start justify-between gap-3">
          <h2
            className={`font-display text-xl leading-tight ${
              dimmed ? 'text-muted' : 'text-charcoal'
            }`}
          >
            {plan.name}
            {plan.product && (
              <span className="mt-1 block font-sans text-[11px] tracking-[0.14em] text-greige uppercase">
                {plan.product.name}
              </span>
            )}
          </h2>

          <div className="flex shrink-0 flex-col items-end gap-1.5">
            {trashed ? (
              <Badge tone="danger">Deleted</Badge>
            ) : plan.is_active ? null : (
              <Badge tone="quiet">Inactive</Badge>
            )}

            {plan.quote_enabled && (
              <Badge tone="quiet">
                <TagIcon className="size-3" />
                Quotes
              </Badge>
            )}
          </div>
        </div>

        {/*
          ارتفاع أدنى للوصف عشان البطاقات تضل مصطفّة حتى لو وحدة
          بلا وصف وجنبها وحدة بسطرين.
        */}
        <p className="mt-2 line-clamp-2 min-h-[2.6rem] text-sm text-muted">
          {plan.description || <span className="text-greige italic">No description</span>}
        </p>

        {/* ------------------------------------------------ price */}
        <div className="mt-5">
          {/*
            key={period} بيجبر React يركّب العنصر من جديد، فتشتغل
            حركة price-swap كل ما تتبدّل المدة.
          */}
          <div key={period} data-price className="flex items-end gap-1.5">
            <span
              className={`font-display text-[2.7rem] leading-[0.95] tabular-nums ${
                dimmed ? 'text-greige' : 'text-charcoal'
              }`}
            >
              {amount(price)}
            </span>
            <span className="pb-1.5 text-xs tracking-[0.14em] text-muted uppercase">
              {CURRENCY_CODE}
            </span>
          </div>

          <div className="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs text-muted">
            <span>{PERIOD_SUFFIX[period]}</span>

            {months > 1 && (
              <>
                <Dot />
                <span>{money(price / months)} / month</span>
              </>
            )}

            {discount > 0 && (
              <span className="rounded-full border border-success/25 bg-success/10 px-2 py-0.5 text-success">
                &minus;{percent(discount)}% · saves {money(saved)}
              </span>
            )}
          </div>
        </div>

        {/* ------------------------------------------------ limits */}
        <div className="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line">
          <Spec
            icon={<UsersIcon className="size-3.5" />}
            value={plan.user_limit.toLocaleString()}
            label={plan.user_limit === 1 ? 'user' : 'users'}
            note={`${money(plan.price_per_user)} each`}
          />
          <Spec
            icon={<BranchIcon className="size-3.5" />}
            value={plan.branch_limit.toLocaleString()}
            label={plan.branch_limit === 1 ? 'branch' : 'branches'}
            note={`${money(plan.price_per_branch)} each`}
          />
          {/* «إضافي» لأن المستودع الافتراضي خارج الحدّ. */}
          <Spec
            icon={<BranchIcon className="size-3.5" />}
            value={plan.warehouse_limit.toLocaleString()}
            label={plan.warehouse_limit === 1 ? 'extra warehouse' : 'extra warehouses'}
            note={`${money(plan.price_per_warehouse)} each`}
          />
        </div>

        {/* ------------------------------------------------ meta */}
        <dl className="mt-4 space-y-1.5 text-xs">
          <Meta label="Base monthly" value={money(baseMonthly)} />

          <Meta
            label="Term discounts"
            value={`${percent(plan.monthly_discount_percent)} · ${percent(
              plan.quarterly_discount_percent,
            )} · ${percent(plan.yearly_discount_percent)}%`}
          />

          {/*
            سقف مرجعي لفريق المبيعات. الباك إند بيخزّنه وبيرجّعه بس ما
            بيطبّقه ولا بيتحقق منه — OrderService بيحط الخصم الإضافي
            null دايماً. فالتسمية "ceiling" مش "discount" عن قصد.
          */}
          <Meta
            label="Manual discount ceiling"
            value={`${percent(plan.max_additional_discount_percent)}%`}
          />

          {trashed && plan.deleted_at && (
            <Meta label="Deleted" value={new Date(plan.deleted_at).toLocaleDateString()} />
          )}
        </dl>
      </div>

      {/* ------------------------------------------------ actions */}
      <footer className="flex items-center justify-end gap-2 border-t border-line/70 px-6 py-3.5">
        {trashed ? (
          <Button variant="secondary" loading={busy} onClick={onRestore}>
            <UndoIcon className="size-3.5" />
            Restore
          </Button>
        ) : (
          <>
            <Button variant="ghost" onClick={onDelete}>
              Delete
            </Button>
            <Button variant="secondary" onClick={onEdit}>
              Edit
            </Button>
          </>
        )}
      </footer>
      </article>
    </TiltCard>
  )
}

/* ------------------------------------------------------------------ */

function Dot() {
  return <span aria-hidden className="size-[3px] rounded-full bg-taupe" />
}

function Badge({ tone, children }: { tone: 'quiet' | 'danger'; children: ReactNode }) {
  const tones = {
    quiet: 'border-taupe/50 bg-sand text-muted',
    danger: 'border-danger/25 bg-danger/10 text-danger',
  } as const

  return (
    <span
      className={`inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-medium whitespace-nowrap ${tones[tone]}`}
    >
      {children}
    </span>
  )
}

function Spec({
  icon,
  value,
  label,
  note,
}: {
  icon: ReactNode
  value: string
  label: string
  note: string
}) {
  return (
    <div className="bg-sand-50/70 px-3.5 py-3">
      <div className="flex items-center gap-1.5 text-muted">
        {icon}
        <span className="text-[11px] font-medium tracking-[0.14em] uppercase">{label}</span>
      </div>
      <p className="mt-1 text-lg text-charcoal tabular-nums">{value}</p>
      <p className="text-[11px] text-greige">{note}</p>
    </div>
  )
}

function Meta({ label, value }: { label: string; value: string }) {
  return (
    <div className="flex items-baseline justify-between gap-3">
      <dt className="text-muted">{label}</dt>
      <dd className="text-charcoal tabular-nums">{value}</dd>
    </div>
  )
}
