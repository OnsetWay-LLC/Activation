import { useEffect, useMemo, useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, Input } from '@/components/ui'
import { Checkbox } from '@/components/Checkbox'
import { errorMessage } from '@/lib/api'
import { createPlan, showPlan, updatePlan } from './api'
import { listProducts } from '@/features/products/api'
import { amount, calcPricing, CURRENCY_CODE, money, percent } from './pricing'
import type { Plan } from './types'

/*
|--------------------------------------------------------------------------
| Plan Editor
|--------------------------------------------------------------------------
|
| نموذج واحد للإنشاء والتعديل، بعمودين: الحقول يسار والتسعير المباشر
| يمين. التسعير بينحسب وأنت عم تكتب بنفس معادلة السيرفر (pricing.ts)،
| عشان ما تضطر تحفظ وترجع تعدّل لتشوف الرقم.
|
| الحالة محفوظة كنصوص مش أرقام: حقل رقم فاضي قيمته '' وهاد شكل صالح
| أثناء الكتابة، بينما 0 أو NaN لأ. التحويل بيصير مرة وحدة عند الإرسال.
|
*/

type FormState = {
  product_id: string
  name: string
  description: string
  user_limit: string
  branch_limit: string
  warehouse_limit: string
  price_per_user: string
  price_per_branch: string
  price_per_warehouse: string
  monthly_discount_percent: string
  quarterly_discount_percent: string
  yearly_discount_percent: string
  max_additional_discount_percent: string
  quote_enabled: boolean
  is_active: boolean
}

const BLANK: FormState = {
  product_id: '',
  name: '',
  description: '',
  user_limit: '',
  branch_limit: '',
  warehouse_limit: '',
  price_per_user: '',
  price_per_branch: '',
  price_per_warehouse: '',
  monthly_discount_percent: '0',
  quarterly_discount_percent: '0',
  yearly_discount_percent: '0',
  max_additional_discount_percent: '0',
  quote_enabled: false,
  is_active: true,
}

function fromPlan(plan: Plan): FormState {
  return {
    product_id: String(plan.product_id),
    name: plan.name,
    description: plan.description ?? '',
    user_limit: String(plan.user_limit),
    branch_limit: String(plan.branch_limit),
    warehouse_limit: String(plan.warehouse_limit),
    price_per_user: trimZeros(plan.price_per_user),
    price_per_branch: trimZeros(plan.price_per_branch),
    price_per_warehouse: trimZeros(plan.price_per_warehouse),
    monthly_discount_percent: trimZeros(plan.monthly_discount_percent),
    quarterly_discount_percent: trimZeros(plan.quarterly_discount_percent),
    yearly_discount_percent: trimZeros(plan.yearly_discount_percent),
    max_additional_discount_percent: trimZeros(plan.max_additional_discount_percent),
    quote_enabled: plan.quote_enabled,
    is_active: plan.is_active,
  }
}

/* السيرفر بيرجّع "12.00" — نعرضها "12" بالحقل، أنضف للتعديل. */
function trimZeros(value: string): string {
  const n = Number(value)
  return Number.isFinite(n) ? String(n) : value
}

/* ------------------------------------------------------------------ */

export function PlanEditor({ planId, onClose }: { planId: number | null; onClose: () => void }) {
  const isEditing = planId !== null
  const queryClient = useQueryClient()

  const planQuery = useQuery({
    queryKey: ['plan', planId],
    queryFn: () => showPlan(planId!),
    enabled: isEditing,
  })

  const [form, setForm] = useState<FormState>(BLANK)
  const productsQuery = useQuery({ queryKey: ['products'], queryFn: listProducts })
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    if (planQuery.data) setForm(fromPlan(planQuery.data))
  }, [planQuery.data])

  function set<K extends keyof FormState>(key: K, value: FormState[K]) {
    setForm((current) => ({ ...current, [key]: value }))
  }

  /*
  | قواعد السيرفر فيها decimal:0,2 — يعني خانتين عشريتين كحد أقصى،
  | وإلا بيرجع 422. منقصّها عند الخروج من الحقل بدل ما نتركه يكتشفها
  | بعد الضغط على حفظ. التغيير ظاهر للمستخدم، مش صامت وقت الإرسال.
  */
  function normalizeDecimal<K extends keyof FormState>(key: K) {
    const raw = String(form[key])
    if (raw === '') return

    const n = Number(raw)
    if (!Number.isFinite(n)) return

    const decimals = raw.split('.')[1]?.length ?? 0
    if (decimals <= 2) return

    set(key, String(Number(n.toFixed(2))) as FormState[K])
  }

  /* ---------------------------------------------- live pricing */

  const preview = useMemo(
    () =>
      calcPricing({
        user_limit: Number(form.user_limit) || 0,
        branch_limit: Number(form.branch_limit) || 0,
        warehouse_limit: Number(form.warehouse_limit) || 0,
        price_per_user: Number(form.price_per_user) || 0,
        price_per_branch: Number(form.price_per_branch) || 0,
        price_per_warehouse: Number(form.price_per_warehouse) || 0,
        monthly_discount_percent: Number(form.monthly_discount_percent) || 0,
        quarterly_discount_percent: Number(form.quarterly_discount_percent) || 0,
        yearly_discount_percent: Number(form.yearly_discount_percent) || 0,
      }),
    [form],
  )

  /* ---------------------------------------------- validation */

  const problems = useMemo(() => {
    const out: string[] = []

    if (form.product_id === '') out.push('Choose a product.')
    if (form.name.trim() === '') out.push('Name is required.')

    const users = Number(form.user_limit)
    if (form.user_limit === '' || !Number.isInteger(users) || users < 1)
      out.push('User limit must be a whole number of 1 or more.')

    const branches = Number(form.branch_limit)
    if (form.branch_limit === '' || !Number.isInteger(branches) || branches < 0)
      out.push('Branch limit must be a whole number of 0 or more.')

    const warehouses = Number(form.warehouse_limit)
    if (form.warehouse_limit === '' || !Number.isInteger(warehouses) || warehouses < 0)
      out.push('Extra warehouse limit must be a whole number of 0 or more.')

    for (const [key, label] of [
      ['price_per_user', 'Price per user'],
      ['price_per_branch', 'Price per branch'],
      ['price_per_warehouse', 'Price per warehouse'],
    ] as const) {
      const n = Number(form[key])
      if (form[key] === '' || !Number.isFinite(n) || n < 0) out.push(`${label} must be 0 or more.`)
    }

    for (const [key, label] of [
      ['monthly_discount_percent', 'Monthly discount'],
      ['quarterly_discount_percent', 'Quarterly discount'],
      ['yearly_discount_percent', 'Yearly discount'],
      ['max_additional_discount_percent', 'Manual discount ceiling'],
    ] as const) {
      const n = Number(form[key])
      if (form[key] === '' || !Number.isFinite(n) || n < 0 || n > 100)
        out.push(`${label} must be between 0 and 100.`)
    }

    return out
  }, [form])

  /* ---------------------------------------------- submit */

  const mutation = useMutation({
    mutationFn: () => {
      const payload = {
        product_id: Number(form.product_id),
        name: form.name.trim(),
        description: form.description.trim() === '' ? null : form.description.trim(),
        user_limit: Number(form.user_limit),
        branch_limit: Number(form.branch_limit),
        warehouse_limit: Number(form.warehouse_limit),
        price_per_user: Number(form.price_per_user),
        price_per_branch: Number(form.price_per_branch),
        price_per_warehouse: Number(form.price_per_warehouse),
        monthly_discount_percent: Number(form.monthly_discount_percent),
        quarterly_discount_percent: Number(form.quarterly_discount_percent),
        yearly_discount_percent: Number(form.yearly_discount_percent),
        max_additional_discount_percent: Number(form.max_additional_discount_percent),
        quote_enabled: form.quote_enabled,
        is_active: form.is_active,
      }

      return isEditing ? updatePlan(planId, payload) : createPlan(payload)
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['plans'] })
      void queryClient.invalidateQueries({ queryKey: ['plans-trashed'] })
      void queryClient.invalidateQueries({ queryKey: ['plan', planId] })
      onClose()
    },
    onError: (err) => setError(errorMessage(err)),
  })

  function onSubmit(event: FormEvent) {
    event.preventDefault()
    setError(null)

    if (problems.length > 0) {
      setError(problems[0])
      return
    }

    mutation.mutate()
  }

  const loading = isEditing && planQuery.isPending

  return (
    /*
    | النافذة محصورة بارتفاع الشاشة والتمرير جوّاها، مش على الصفحة كلها.
    | السبب: لوحة التسعير يمين لازم تضل ظاهرة وأنت عم تعدّل الخصومات
    | تحت — وهي بالضبط فايدتها. sticky ما بتشتغل هون لأن Card عليها
    | overflow-hidden (بتصير هي حاوية التمرير)، فالحل إن كل عمود يمرّر
    | حاله على الشاشات العريضة.
    */
    <div className="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-charcoal/30 px-4 py-8 backdrop-blur-[2px]">
      <Card className="flex max-h-[calc(100vh_-_4rem)] w-full max-w-5xl flex-col overflow-hidden">
        <form onSubmit={onSubmit} noValidate className="flex min-h-0 flex-1 flex-col">
          <header className="flex shrink-0 items-start justify-between gap-4 border-b border-line px-7 py-5">
            <div>
              <h2 className="font-display text-xl text-charcoal">
                {isEditing ? 'Edit plan' : 'New plan'}
              </h2>
              <p className="mt-0.5 text-xs text-muted">
                Prices update as you type, using the same formula as the server.
              </p>
            </div>

            <Button type="button" variant="ghost" onClick={onClose}>
              Close
            </Button>
          </header>

          {loading ? (
            <div className="px-7 py-24 text-center text-sm text-greige">Loading plan…</div>
          ) : planQuery.isError ? (
            <div className="px-7 py-24 text-center text-sm text-danger">
              {errorMessage(planQuery.error)}
            </div>
          ) : (
            <div className="grid min-h-0 flex-1 overflow-y-auto lg:grid-cols-[1.3fr_1fr] lg:overflow-hidden">
              {/* ------------------------------------------ fields */}
              <div className="px-7 py-6 lg:overflow-y-auto">
                <Section title="Identity">
                  <div className="sm:col-span-2">
                    <Label htmlFor="p-product">Product</Label>
                    <select
                      id="p-product"
                      value={form.product_id}
                      onChange={(e) => set('product_id', e.target.value)}
                      required
                      className="w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                    >
                      <option value="">Choose a product…</option>
                      {(productsQuery.data ?? []).map((p) => (
                        <option key={p.id} value={p.id}>
                          {p.name}
                        </option>
                      ))}
                    </select>
                  </div>

                  <div className="sm:col-span-2">
                    <Label htmlFor="p-name">Name</Label>
                    <Input
                      id="p-name"
                      value={form.name}
                      onChange={(e) => set('name', e.target.value)}
                      maxLength={100}
                      placeholder="Essential"
                      required
                    />
                  </div>

                  <div className="sm:col-span-2">
                    <Label htmlFor="p-description">Description</Label>
                    <textarea
                      id="p-description"
                      value={form.description}
                      onChange={(e) => set('description', e.target.value)}
                      maxLength={500}
                      rows={2}
                      placeholder="Who this plan is for."
                      className="w-full resize-y rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal placeholder:text-placeholder focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
                    />
                    <p className="mt-1 text-right text-[11px] text-greige tabular-nums">
                      {form.description.length}/500
                    </p>
                  </div>
                </Section>

                {/*
                  الترتيب مزدوج لا متسلسل: كل صفّ **مورد واحد** — حدّه
                  ثم سعره.

                  كان الستة مسرودين (ثلاث حدود ثم ثلاثة أسعار) داخل شبكة
                  بعمودين، فالتوزيع بيطلع «حدّ المستودعات» جنب «سعر
                  المستخدم» و«سعر الفرع» جنب «سعر المستودع» — حقلان لا
                  علاقة بينهما في كل صفّ، والعين بتقرأ الصفّ وحدة واحدة
                  فبتربط الغلط بالغلط.

                  بالتزويج، كل صفّ بيقرأ: «المستخدمون: كم وبكم».
                */}
                <Section title="Capacity" hint="What the customer gets — and what it pays for.">
                  <NumField
                    id="p-users"
                    label="User limit"
                    value={form.user_limit}
                    onChange={(v) => set('user_limit', v)}
                    min={1}
                    step={1}
                  />
                  <NumField
                    id="p-price-user"
                    label="Price per user"
                    suffix={CURRENCY_CODE}
                    value={form.price_per_user}
                    onChange={(v) => set('price_per_user', v)}
                    onBlur={() => normalizeDecimal('price_per_user')}
                    min={0}
                    step={0.01}
                  />

                  <NumField
                    id="p-branches"
                    label="Branch limit"
                    value={form.branch_limit}
                    onChange={(v) => set('branch_limit', v)}
                    min={0}
                    step={1}
                  />
                  <NumField
                    id="p-price-branch"
                    label="Price per branch"
                    suffix={CURRENCY_CODE}
                    value={form.price_per_branch}
                    onChange={(v) => set('price_per_branch', v)}
                    onBlur={() => normalizeDecimal('price_per_branch')}
                    min={0}
                    step={0.01}
                  />

                  {/*
                    «إضافي» في التسمية مقصود: كل صالون بياخد مستودعاً
                    افتراضياً مع التجهيز خارج هذا الحدّ، فصفر هون معناه
                    «المستودع الافتراضي وبس» لا «بلا مستودعات».
                  */}
                  <NumField
                    id="p-warehouses"
                    label="Extra warehouse limit"
                    value={form.warehouse_limit}
                    onChange={(v) => set('warehouse_limit', v)}
                    min={0}
                    step={1}
                  />
                  <NumField
                    id="p-price-warehouse"
                    label="Price per warehouse"
                    suffix={CURRENCY_CODE}
                    value={form.price_per_warehouse}
                    onChange={(v) => set('price_per_warehouse', v)}
                    onBlur={() => normalizeDecimal('price_per_warehouse')}
                    min={0}
                    step={0.01}
                  />
                </Section>

                <Section
                  title="Term discounts"
                  hint="Applied to the base monthly price multiplied by the term length."
                >
                  <NumField
                    id="p-d-monthly"
                    label="Monthly"
                    suffix="%"
                    value={form.monthly_discount_percent}
                    onChange={(v) => set('monthly_discount_percent', v)}
                    onBlur={() => normalizeDecimal('monthly_discount_percent')}
                    min={0}
                    max={100}
                    step={0.01}
                  />
                  <NumField
                    id="p-d-quarterly"
                    label="Quarterly"
                    suffix="%"
                    value={form.quarterly_discount_percent}
                    onChange={(v) => set('quarterly_discount_percent', v)}
                    onBlur={() => normalizeDecimal('quarterly_discount_percent')}
                    min={0}
                    max={100}
                    step={0.01}
                  />
                  <NumField
                    id="p-d-yearly"
                    label="Yearly"
                    suffix="%"
                    value={form.yearly_discount_percent}
                    onChange={(v) => set('yearly_discount_percent', v)}
                    onBlur={() => normalizeDecimal('yearly_discount_percent')}
                    min={0}
                    max={100}
                    step={0.01}
                  />
                  <NumField
                    id="p-d-max"
                    label="Manual ceiling"
                    suffix="%"
                    value={form.max_additional_discount_percent}
                    onChange={(v) => set('max_additional_discount_percent', v)}
                    onBlur={() => normalizeDecimal('max_additional_discount_percent')}
                    min={0}
                    max={100}
                    step={0.01}
                    /*
                      صريحة: الحقل بينحفظ بس ما بيأثر على أي سعر. الباك
                      إند ما بيطبّقه ولا بيتحقق منه حالياً.
                    */
                    hint="Stored for reference — not applied to any price yet."
                  />
                </Section>

                <Section title="Availability">
                  <div className="space-y-3 sm:col-span-2">
                    <Checkbox
                      id="p-active"
                      checked={form.is_active}
                      onChange={(v) => set('is_active', v)}
                    >
                      Active — can be picked for new subscriptions
                    </Checkbox>

                    <Checkbox
                      id="p-quote"
                      checked={form.quote_enabled}
                      onChange={(v) => set('quote_enabled', v)}
                    >
                      Allow clients to request a quote for this plan
                    </Checkbox>
                  </div>
                </Section>
              </div>

              {/* ------------------------------------------ live pricing */}
              <aside className="border-t border-line bg-sand-50/60 px-7 py-6 lg:overflow-y-auto lg:border-t-0 lg:border-l">
                <div>
                  <p className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
                    Base monthly
                  </p>

                  <div key={preview.base_monthly_price} data-price className="mt-1 flex items-end gap-1.5">
                    <span className="font-display text-[2.4rem] leading-none text-charcoal tabular-nums">
                      {amount(preview.base_monthly_price)}
                    </span>
                    <span className="pb-1 text-xs tracking-[0.14em] text-muted uppercase">
                      {CURRENCY_CODE}
                    </span>
                  </div>

                  {/* من وين جاء الرقم — بلا هاد السطر الرقم بيبان سحري */}
                  <p className="mt-2 text-xs text-muted">
                    {Number(form.user_limit) || 0} × {amount(form.price_per_user)}
                    {'  +  '}
                    {Number(form.branch_limit) || 0} × {amount(form.price_per_branch)}
                    {'  +  '}
                    {Number(form.warehouse_limit) || 0} × {amount(form.price_per_warehouse)}
                  </p>

                  <div className="mt-6 space-y-2.5">
                    <TermRow
                      label="Monthly"
                      months={1}
                      total={preview.monthly_price}
                      base={preview.base_monthly_price}
                      discount={Number(form.monthly_discount_percent) || 0}
                    />
                    <TermRow
                      label="Quarterly"
                      months={3}
                      total={preview.quarterly_price}
                      base={preview.base_monthly_price}
                      discount={Number(form.quarterly_discount_percent) || 0}
                    />
                    <TermRow
                      label="Yearly"
                      months={12}
                      total={preview.yearly_price}
                      base={preview.base_monthly_price}
                      discount={Number(form.yearly_discount_percent) || 0}
                    />
                  </div>

                  {problems.length > 0 && (
                    <ul className="mt-6 space-y-1 border-t border-line pt-4 text-xs text-muted">
                      {problems.map((problem) => (
                        <li key={problem}>· {problem}</li>
                      ))}
                    </ul>
                  )}
                </div>
              </aside>
            </div>
          )}

          {error && (
            <p role="alert" className="shrink-0 border-t border-line px-7 py-3 text-sm text-danger">
              {error}
            </p>
          )}

          <footer className="flex shrink-0 justify-end gap-3 border-t border-line px-7 py-4">
            <Button type="button" variant="secondary" onClick={onClose}>
              Cancel
            </Button>
            <Button
              type="submit"
              loading={mutation.isPending}
              disabled={loading || problems.length > 0}
            >
              {isEditing ? 'Save changes' : 'Create plan'}
            </Button>
          </footer>
        </form>
      </Card>
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Section({
  title,
  hint,
  children,
}: {
  title: string
  hint?: string
  children: ReactNode
}) {
  return (
    <section className="mt-7 first:mt-0">
      <h3 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">{title}</h3>
      {hint && <p className="mt-1 text-xs text-greige">{hint}</p>}

      <div className="mt-3 grid gap-x-5 gap-y-4 sm:grid-cols-2">{children}</div>
    </section>
  )
}

function Label({ htmlFor, children }: { htmlFor: string; children: ReactNode }) {
  return (
    <label htmlFor={htmlFor} className="mb-1.5 block text-xs tracking-wide text-muted">
      {children}
    </label>
  )
}

function NumField({
  id,
  label,
  value,
  onChange,
  onBlur,
  suffix,
  hint,
  min,
  max,
  step,
}: {
  id: string
  label: string
  value: string
  onChange: (value: string) => void
  onBlur?: () => void
  suffix?: string
  hint?: string
  min?: number
  max?: number
  step?: number
}) {
  return (
    <div>
      <Label htmlFor={id}>{label}</Label>

      <div className="relative">
        <Input
          id={id}
          type="number"
          inputMode="decimal"
          value={value}
          onChange={(e) => onChange(e.target.value)}
          onBlur={onBlur}
          min={min}
          max={max}
          step={step}
          className={`tabular-nums ${suffix ? 'pr-12' : ''}`}
        />

        {suffix && (
          <span className="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-[11px] tracking-wide text-greige">
            {suffix}
          </span>
        )}
      </div>

      {hint && <p className="mt-1 text-[11px] text-greige">{hint}</p>}
    </div>
  )
}

function TermRow({
  label,
  months,
  total,
  base,
  discount,
}: {
  label: string
  months: number
  total: number
  base: number
  discount: number
}) {
  const saved = base * months - total

  return (
    <div className="rounded-lg border border-line bg-surface px-3.5 py-2.5">
      <div className="flex items-baseline justify-between gap-3">
        <span className="text-sm text-charcoal">{label}</span>
        <span key={total} data-price className="text-sm text-charcoal tabular-nums">
          {money(total)}
        </span>
      </div>

      <div className="mt-1 flex items-baseline justify-between gap-3 text-[11px] text-muted">
        <span>
          {months} {months === 1 ? 'month' : 'months'}
          {discount > 0 && ` · −${percent(discount)}%`}
        </span>

        {saved > 0 ? (
          <span className="text-success">saves {money(saved)}</span>
        ) : (
          <span className="text-greige">{money(total / months)} / month</span>
        )}
      </div>
    </div>
  )
}
