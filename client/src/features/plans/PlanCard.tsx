import { useState, type CSSProperties, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { TiltCard } from '@/components/TiltCard'
import { BranchIcon, SprigIcon, TagIcon, UsersIcon } from '@/components/icons'
import { amount, CURRENCY_CODE, money } from '@/lib/money'
import { priceFor } from './api'
import { PERIOD_MONTHS, type BillingPeriod, type Plan } from './types'

/*
|--------------------------------------------------------------------------
| Plan Card
|--------------------------------------------------------------------------
|
| نفس لغة بطاقة الخطة في لوحة الأدمن — زجاج و 3D — بس من زاوية
| العميل: بلا حقول إدارية (حالة النشاط · سقف الخصم اليدوي · تواريخ
| الإنشاء)، وبفعل واحد واضح بدل تعديل وحذف.
|
| الفعل بيتحدّد من quote_enabled:
|
|   false → طلب مباشر، السعر معروف من السيرفر
|   true  → عرض سعر، لأن العدد بيحدّده العميل وفريق المبيعات بيسعّره
|
*/

export function PlanCard({
  plan,
  period,
  index,
  busy = false,
  onChoose,
  onQuote,
}: {
  plan: Plan
  period: BillingPeriod
  index: number
  busy?: boolean
  onChoose: () => void
  onQuote: (users: number, branches: number, warehouses: number) => void
}) {
  const { t } = useTranslation()
  const [quoting, setQuoting] = useState(false)

  const months = PERIOD_MONTHS[period]
  const price = priceFor(plan.pricing, period)

  /*
  | السعر قبل خصم المدة = سعر الشهر الأساسي × عدد الشهور. هاد بالضبط
  | اللي بيحسبه السيرفر قبل ما يطبّق النسبة، فالفرق بينه وبين price
  | هو التوفير الفعلي مش تقدير.
  */
  const listPrice = Number(plan.pricing?.base_monthly_price ?? 0) * months
  const saved = listPrice - price

  return (
    <TiltCard data-card style={{ '--card-index': index } as CSSProperties} className="h-full">
      <article
        className={
          'group relative flex h-full flex-col overflow-hidden rounded-[22px] border ' +
          'border-cream-line/70 bg-surface/70 backdrop-blur-xl ' +
          'transition-[box-shadow,border-color] duration-300 ' +
          /*
            زجاج: سطح شبه شفاف + ضباب خلفي، فالصورة بتبان من ورا
            البطاقة. الظل الداخلي العلوي بيوهم إن الحافة بتلقط الضوء
            — هاد اللي بيعطي إحساس السماكة.
          */
          'shadow-[0_1px_0_0_rgba(255,255,255,0.35)_inset,0_18px_44px_-26px_rgba(60,48,38,0.5)] ' +
          'hover:border-taupe/80 hover:shadow-[0_1px_0_0_rgba(255,255,255,0.45)_inset,0_28px_60px_-28px_rgba(60,48,38,0.65)]'
        }
      >
        <span
          aria-hidden
          className="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r from-mocha via-taupe to-transparent"
        />

        {/* غصن الزيتون — نفس المحرّف الزخرفي في شاشات الدخول */}
        <SprigIcon
          className={
            'pointer-events-none absolute -end-7 -bottom-6 size-44 rotate-[14deg] text-taupe ' +
            'opacity-[0.14] transition-opacity duration-500 group-hover:opacity-[0.26]'
          }
        />

        <div className="relative flex flex-1 flex-col p-6 pt-7">
          {/* -------------------------------------------- identity */}
          <div className="flex items-start justify-between gap-3">
            <h2 className="bidi-auto font-display text-xl leading-tight text-ink">{plan.name}</h2>

            {plan.quote_enabled && (
              <span className="flex shrink-0 items-center gap-1 rounded-full border border-cream-line bg-cream-field px-2 py-0.5 text-[10.5px] tracking-[0.1em] text-greige uppercase">
                <TagIcon className="size-3" />
                {t('plans.custom')}
              </span>
            )}
          </div>

          {/* اسم الخطة ووصفها من قاعدة البيانات — ممكن يكونوا بلغة غير لغة الواجهة */}
          <p className="bidi-auto mt-2 line-clamp-2 min-h-[2.6rem] text-sm text-ink-soft">
            {plan.description}
          </p>

          {/* ----------------------------------------------- price */}
          <div className="mt-5">
            {/*
              key={period} بيجبر React يركّب العنصر من جديد، فتشتغل
              حركة price-swap كل ما تتبدّل المدة — بلاها الرقم بينط
              فجأة وما بتلاحظ إنه تغيّر أصلاً.
            */}
            <div key={period} data-price className="flex flex-wrap items-end gap-x-1.5">
              {/*
                حجم مرن مش ثابت: 2.7rem كان بيعطي عرض 230px لسعر
                "1,584.00" داخل بطاقة عرضها الداخلي 232 على شاشة
                320 — على الحافة تماماً، وسعر بخمس خانات بيطلع برّا.
                clamp بينزل لـ1.9rem على الضيق وبيرجع للحجم المصمّم
                من ~540px وفوق.
              */}
              <span className="font-display text-[clamp(1.9rem,8vw,2.7rem)] leading-[0.95] text-ink tabular-nums">
                {amount(price)}
              </span>
              <span className="pb-1.5 text-xs tracking-[0.14em] text-ink-soft uppercase">
                {CURRENCY_CODE}
              </span>
            </div>

            <div className="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs text-ink-soft">
              <span>{t(`plans.per.${period}`)}</span>

              {months > 1 && (
                <>
                  <span aria-hidden className="size-1 rounded-full bg-cream-line" />
                  <span>{t('plans.perMonth', { amount: money(price / months) })}</span>
                </>
              )}

              {saved > 0 && (
                <span className="rounded-full border border-success/25 bg-success/10 px-2 py-0.5 text-success">
                  {t('plans.saves', { amount: money(saved) })}
                </span>
              )}
            </div>
          </div>

          {/* ---------------------------------------------- limits */}
          <div className="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-cream-line bg-cream-line">
            <Spec
              icon={<UsersIcon className="size-3.5" />}
              value={plan.limits.users.toLocaleString()}
              label={t('plans.users')}
              note={t('plans.each', { amount: money(plan.unit_pricing.price_per_user) })}
            />
            <Spec
              icon={<BranchIcon className="size-3.5" />}
              value={plan.limits.branches.toLocaleString()}
              label={t('plans.branches')}
              note={t('plans.each', { amount: money(plan.unit_pricing.price_per_branch) })}
            />
          </div>
        </div>

        {/* --------------------------------------------- action */}
        <footer className="border-t border-cream-line/70 p-5">
          {plan.quote_enabled && quoting ? (
            <QuoteForm
              planId={plan.id}
              busy={busy}
              onCancel={() => setQuoting(false)}
              onSubmit={onQuote}
            />
          ) : (
            <button
              type="button"
              disabled={busy}
              onClick={() => (plan.quote_enabled ? setQuoting(true) : onChoose())}
              className={
                'group/btn flex w-full items-center justify-center gap-2.5 rounded-[10px] py-3.5 ' +
                'text-[12px] tracking-[0.16em] uppercase transition-all duration-250 ' +
                'disabled:cursor-not-allowed disabled:opacity-55 ' +
                'focus:outline-none focus-visible:ring-2 focus-visible:ring-mocha/40 ' +
                (plan.quote_enabled
                  ? 'border border-cream-line bg-cream-field text-ink hover:border-mocha/60 hover:bg-sand/50'
                  : 'bg-mocha text-white hover:bg-mocha-dark shadow-[0_6px_18px_-8px_rgba(122,98,79,0.75)]')
              }
            >
              {busy && (
                <span className="size-3.5 animate-spin rounded-full border-2 border-current/60 border-t-transparent" />
              )}
              {plan.quote_enabled ? t('plans.requestQuote') : t('plans.choose')}
            </button>
          )}
        </footer>
      </article>
    </TiltCard>
  )
}

/* ------------------------------------------------------------------ */

function Spec({
  icon,
  value,
  label,
  note,
}: {
  icon: React.ReactNode
  value: string
  label: string
  note: string
}) {
  return (
    <div className="bg-surface/60 px-3.5 py-3">
      <div className="flex items-center gap-1.5 text-greige">
        {icon}
        {/* min-w-0: العنصر داخل flex ما بيصغر تحت min-content، فبلاها
            break-words ما بيشتغل والنص بيطلع برّا الإطار */}
        <span className="hyphens-auto min-w-0 text-[10.5px] tracking-[0.14em] break-words uppercase">
          {label}
        </span>
      </div>

      <div className="mt-1 font-display text-lg leading-none text-ink tabular-nums">{value}</div>
      <div className="mt-1 text-[11px] text-ink-soft/85">{note}</div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

/*
| نموذج عرض السعر — بينفتح داخل البطاقة بدل حوار منفصل.
|
| ثلاثة حقول، ومرآة لـ CreateQuoteRequest:
|   requested_users       min 1 · max 100000
|   requested_branches    min 1 · max 10000
|   requested_warehouses  min 0 · max 10000   ← صفر مقبول
|
| المستودعات حدّها الأدنى صفر بعكس أختيه: كل صالون بياخد مستودعاً
| افتراضياً مع التجهيز خارج أي حدّ، فـ«ما بدي إضافيين» طلب صالح
| لا حقل ناقص. ولهيك الحقل بينبعت صفراً لمّا يُترك فاضياً بدل ما
| يمنع الإرسال.
*/
function QuoteForm({
  planId,
  busy,
  onCancel,
  onSubmit,
}: {
  planId: number
  busy: boolean
  onCancel: () => void
  onSubmit: (users: number, branches: number, warehouses: number) => void
}) {
  const { t } = useTranslation()
  const [users, setUsers] = useState('')
  const [branches, setBranches] = useState('')
  const [warehouses, setWarehouses] = useState('')

  function submit(event: FormEvent) {
    event.preventDefault()

    const u = Number(users)
    const b = Number(branches)

    /* الحد الأدنى 1 — الصفر بيرجع 422 من السيرفر بلا فايدة */
    if (!Number.isInteger(u) || u < 1) return
    if (!Number.isInteger(b) || b < 1) return

    /* الفاضي = صفر: الحقل اختياري، وما بيمنع الإرسال. */
    const w = warehouses.trim() === '' ? 0 : Number(warehouses)
    if (!Number.isInteger(w) || w < 0) return

    onSubmit(u, b, w)
  }

  return (
    <form onSubmit={submit} className="space-y-3">
      <div className="grid grid-cols-2 gap-3">
        <NumberField
          id={`quote-users-${planId}`}
          label={t('plans.quote.users')}
          max={100000}
          value={users}
          onChange={setUsers}
        />
        <NumberField
          id={`quote-branches-${planId}`}
          label={t('plans.quote.branches')}
          max={10000}
          value={branches}
          onChange={setBranches}
        />
      </div>

      {/* بعرض كامل: الحقل اختياري وسطره بيحمل شرحه. */}
      <NumberField
        id={`quote-warehouses-${planId}`}
        label={t('plans.quote.warehouses')}
        max={10000}
        value={warehouses}
        onChange={setWarehouses}
      />

      <p className="text-[11px] leading-relaxed text-ink-soft/85">
        {t('plans.quote.warehousesHint')}
      </p>

      <div className="flex gap-2">
        <button
          type="submit"
          disabled={busy}
          className="flex flex-1 items-center justify-center gap-2 rounded-[10px] bg-mocha py-3 text-[11.5px] tracking-[0.14em] text-white uppercase transition-colors hover:bg-mocha-dark disabled:cursor-not-allowed disabled:opacity-55"
        >
          {busy && (
            <span className="size-3.5 animate-spin rounded-full border-2 border-white/60 border-t-transparent" />
          )}
          {t('plans.quote.submit')}
        </button>

        <button
          type="button"
          onClick={onCancel}
          className="rounded-[10px] border border-cream-line px-4 text-[11.5px] tracking-[0.14em] text-ink-soft uppercase transition-colors hover:bg-sand/50 hover:text-ink"
        >
          {t('plans.quote.cancel')}
        </button>
      </div>
    </form>
  )
}

function NumberField({
  id,
  label,
  max,
  value,
  onChange,
}: {
  id: string
  label: string
  max: number
  value: string
  onChange: (next: string) => void
}) {
  return (
    <div>
      <label
        htmlFor={id}
        className="mb-1.5 block text-[10px] tracking-[0.14em] text-greige uppercase"
      >
        {label}
      </label>

      <input
        id={id}
        type="number"
        inputMode="numeric"
        min={1}
        max={max}
        required
        dir="ltr"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full rounded-[9px] border border-cream-line bg-cream-field px-3 py-2.5 text-sm text-ink tabular-nums transition-colors focus:border-mocha/60 focus:outline-none focus:ring-[3px] focus:ring-mocha/18 rtl:text-right"
      />
    </div>
  )
}
