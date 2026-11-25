import { useEffect, useState, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { useNavigate, useParams } from 'react-router-dom'
import { AppBar } from '@/components/AppBar'
import { ScenicBackground } from '@/components/ScenicBackground'
import { logout } from '@/features/auth/api'
import { amount, CURRENCY_CODE } from '@/lib/money'
import { PaymentDetails } from './PaymentDetails'
import {
  createPayment,
  fetchPaymentAccounts,
  forgetOrder,
  paymentErrorKey,
  PAYMENT_METHODS,
  PROOF_ACCEPT,
  PROOF_MAX_BYTES,
  PROOF_TYPES,
  recallOrder,
  type PaymentAccount,
  type PaymentMethod,
} from './api'
import { useStageGuard } from '@/features/journey/useStageGuard'
import type { Order } from '@/features/plans/api'

/*
|--------------------------------------------------------------------------
| Payment
|--------------------------------------------------------------------------
|
| الخطوة الثانية: الخطة → **الدفع** → تحقّق الأدمن → تفعيل → صالون.
|
| الشاشة بتسجّل دفعة صارت برّا النظام (حوالة · كليك · نقد)، مش
| بتنفّذ دفعة. حتى visa: تكامل البوابة لسا ما انعمل، والسيرفر بيكتب
| gateway_transaction_id = null دايماً. فما في حقل بطاقة هون.
|
| المبلغ معروض مش مُدخل — السيرفر بياخده من order.final_price.
|
*/

const PAYABLE_STAGES = ['awaiting_payment', 'payment_rejected'] as const

export default function PaymentPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { orderId } = useParams()

  const id = Number(orderId)

  /*
  | الدفع مسموح في مرحلتين فقط. بلا هاد، رابط /payment/40 كان
  | بيفتح النموذج حتى بعد ما تدفع ويتفعّل صالونك — وبيسمح بدفعة
  | ثانية لطلب مدفوع.
  */
  const guard = useStageGuard(PAYABLE_STAGES)

  const [order, setOrder] = useState<Order | null>(null)

  /*
  | null = لسا عم تحمّل، [] = حمّلت وما في حسابات.
  | الفرق مهم: الثانية بتعرض "اسأل فريقنا"، والأولى ما بتعرض إشي.
  */
  const [accounts, setAccounts] = useState<PaymentAccount[] | null>(null)

  const [method, setMethod] = useState<PaymentMethod>('bank_transfer')
  const [reference, setReference] = useState('')
  const [notes, setNotes] = useState('')
  const [proof, setProof] = useState<File | null>(null)

  const [errorKey, setErrorKey] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(false)

  useEffect(() => {
    if (Number.isInteger(id)) setOrder(recallOrder(id))
  }, [id])

  useEffect(() => {
    let alive = true

    fetchPaymentAccounts()
      .then((list) => alive && setAccounts(list))
      /*
        فشل الجلب ما بيوقف الدفع: العميل ممكن يكون عارف الحساب
        أصلاً من إيميل سابق. [] بتعرض "اسأل فريقنا" وبيكمّل.
      */
      .catch(() => alive && setAccounts([]))

    return () => {
      alive = false
    }
  }, [])

  async function onSignOut() {
    await logout()
    navigate('/login', { replace: true })
  }

  function pickProof(file: File | null) {
    setErrorKey(null)

    if (!file) {
      setProof(null)
      return
    }

    /*
      الفحص هون بيوفّر رفع 5 ميغا عشان يرجع 422. السيرفر بيضل
      المرجع — هاد تحسين تجربة، مش أمان.
    */
    if (!PROOF_TYPES.includes(file.type)) {
      setErrorKey('payment.errors.badType')
      return
    }

    if (file.size > PROOF_MAX_BYTES) {
      setErrorKey('payment.errors.tooLarge')
      return
    }

    setProof(file)
  }

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setErrorKey(null)

    /*
      الباك إند بيقبل الاثنين فاضيين، بس دفعة بلا مرجع ولا إيصال
      ما بيقدر الأدمن يتحقق منها — فبترجع مرفوضة حتماً. منمنعها
      هون بدل ما ننتظر الرفض.

      النقد مستثنى: بينتسلّم باليد، وما بيطلع منه مرجع.
    */
    if (method !== 'cash' && !reference.trim() && !proof) {
      setErrorKey('payment.errors.needsProof')
      return
    }

    setBusy(true)

    try {
      await createPayment(id, { method, reference, notes, proof })
      forgetOrder(id)
      setDone(true)
    } catch (err) {
      setErrorKey(paymentErrorKey(err))
    } finally {
      setBusy(false)
    }
  }

  /* بلا وميض: ما منعرض النموذج ثم نحوّل عنه */
  if (guard.state === 'checking') {
    return (
      <div className="relative min-h-screen">
        <ScenicBackground glow={false} />

        <div className="relative">
          <AppBar onSignOut={onSignOut} />

          <main className="mx-auto max-w-[820px] px-5 py-12">
            <div className="h-[520px] animate-pulse rounded-[22px] border border-cream-line/50 bg-surface/40 backdrop-blur-xl" />
          </main>
        </div>
      </div>
    )
  }

  return (
    <div className="relative min-h-screen">
      <ScenicBackground glow={false} />

      <div className="relative">
        <AppBar onSignOut={onSignOut} />

        <main data-page className="mx-auto max-w-[820px] px-5 py-12">
          {/*
            الرجوع للخطط فوق البطاقة مش جنب زر الإرسال: جنبه بيقرأ
            كإجراء بديل بنفس الوزن، وفوقها بيقرأ كتنقّل — وهو اللي هو.

            بينختفي في حالة النجاح لأن هناك في زر رجوع أصلاً، واثنان
            بنفس الوجهة على نفس الشاشة تكرار.
          */}
          {!done && (
            <div className="mb-5">
              <BackToPlans onClick={() => navigate('/')} />
            </div>
          )}

          {done ? (
            <Panel>
              <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-success/12 text-success">
                <svg
                  viewBox="0 0 24 24"
                  className="size-7"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth={1.5}
                  aria-hidden
                >
                  <circle cx="12" cy="12" r="9" />
                  <path d="m8 12.4 2.6 2.6L16 9.6" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
              </span>

              <h1 className="mt-6 text-center font-display text-[1.8rem] leading-tight text-ink">
                {t('payment.done.title')}
              </h1>

              <p className="mt-3 text-center text-[13.5px] leading-relaxed text-ink-soft">
                {t('payment.done.body')}
              </p>

              <div className="mt-8 text-center">
                <button
                  type="button"
                  onClick={() => navigate('/plans')}
                  className="rounded-[10px] border border-cream-line bg-cream-field px-6 py-3 text-[12px] tracking-[0.16em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
                >
                  {t('payment.backToPlans')}
                </button>
              </div>
            </Panel>
          ) : (
            <Panel>
              <h1 className="text-center font-display text-[clamp(1.55rem,7vw,2.2rem)] leading-tight text-ink">
                {t('payment.title')}
              </h1>

              <p className="mx-auto mt-3 max-w-[26rem] text-center text-[13.5px] leading-relaxed text-ink-soft">
                {t('payment.subtitle')}
              </p>

              <Summary id={id} order={order} />

              <form onSubmit={onSubmit} className="mt-7" noValidate>
                <MethodPicker value={method} onChange={setMethod} />

                <PaymentDetails method={method} accounts={accounts} />

                {/*
                  المرجع والإيصال جنب بعض: الاثنان بيثبتوا نفس الإشي
                  بطريقتين، والعميل بيختار وحدة منهم غالباً — فقربهم
                  بيوضّح إنهما بديلان مش خطوتان.
                */}
                <div className="grid gap-x-6 sm:grid-cols-2">
                  <TextField
                    id="reference"
                    label={t('payment.reference')}
                    placeholder={t('payment.referencePlaceholder')}
                    maxLength={190}
                    value={reference}
                    onChange={setReference}
                  />

                  <ProofField file={proof} onPick={pickProof} />
                </div>

                <TextArea
                  id="notes"
                  label={t('payment.notes')}
                  placeholder={t('payment.notesPlaceholder')}
                  maxLength={1000}
                  value={notes}
                  onChange={setNotes}
                />

                {errorKey && (
                  <p role="alert" className="mt-4 text-sm text-danger">
                    {t(errorKey)}
                  </p>
                )}

                {/*
                  الزر ما بيمتد على العرض كله: 820px من الموكا الصلب
                  بتبلع الشاشة، وهدف الضغط بيصير أعرض من أي مسافة
                  بيقطعها المؤشر بشكل مفيد.
                */}
                <button
                  type="submit"
                  disabled={busy}
                  className="mx-auto mt-7 flex w-full max-w-[22rem] items-center justify-center gap-3 rounded-[10px] bg-mocha py-[15px] text-[12.5px] tracking-[0.18em] text-white uppercase shadow-[0_6px_18px_-8px_rgba(122,98,79,0.75)] transition-all duration-250 hover:bg-mocha-dark disabled:cursor-not-allowed disabled:opacity-55"
                >
                  {busy && (
                    <span className="size-4 animate-spin rounded-full border-2 border-white/70 border-t-transparent" />
                  )}
                  {t('payment.submit')}
                </button>
              </form>
            </Panel>
          )}
        </main>
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Panel({ children }: { children: React.ReactNode }) {
  return (
    <div
      className="rounded-[22px] border border-cream-line/70 bg-surface/75 px-6 py-9 backdrop-blur-xl sm:px-10"
      style={{
        boxShadow: '0 1px 0 0 rgba(255,255,255,0.35) inset, 0 20px 50px -28px rgba(60,48,38,0.55)',
      }}
    >
      {children}
    </div>
  )
}

/*
| ملخّص الطلب. بينقرأ من sessionStorage لأن ما في
| GET /client/orders/{id} — شوف api.ts.
|
| لو ضاع (تبويب جديد · تخزين محجوب)، منعرض الرقم وحده ومنكمّل:
| المبلغ بيتحدّد على السيرفر من الطلب نفسه، فالملخّص للطمأنة مش
| للحساب. حجب النموذج هون بيوقف عميل دافع عن التسجيل بلا سبب.
*/
function Summary({ id, order }: { id: number; order: Order | null }) {
  const { t } = useTranslation()

  return (
    <div className="mt-7 rounded-[14px] border border-cream-line bg-cream-field/70 px-5 py-4">
      {/*
        flex-wrap على الصفّين: على 320px الوسم والقيمة بينضغطوا على
        بعض و"المبلغ المستحق" بينكسر لسطرين جنب الرقم. مع الالتفاف
        بينزل السطر الثاني كامل بدل ما ينحشر.
      */}
      <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
        <span className="text-[11px] tracking-[0.16em] text-greige uppercase">
          {t('payment.order', { id })}
        </span>

        {order && (
          <span className="bidi-auto text-[13px] text-ink-soft">
            {order.plan.name} · {t(`plans.period.${order.billing_period}`)}
          </span>
        )}
      </div>

      {order && (
        <div className="mt-3 flex flex-wrap items-end justify-between gap-x-3 gap-y-1 border-t border-cream-line pt-3">
          <span className="text-[12px] text-ink-soft">{t('payment.amountDue')}</span>

          <span className="flex items-end gap-1.5">
            <span className="font-display text-[clamp(1.4rem,6vw,1.7rem)] leading-none text-ink tabular-nums">
              {amount(order.pricing.final_price)}
            </span>
            <span className="pb-0.5 text-[11px] tracking-[0.14em] text-ink-soft uppercase">
              {CURRENCY_CODE}
            </span>
          </span>
        </div>
      )}
    </div>
  )
}

/*
| طرق الدفع كأزرار مش قائمة منسدلة: أربع خيارات بس، وإظهارها كلها
| بيخلّي العميل يشوف إنه في حوالة وكليك بلا ما يفتح إشي.
*/
function MethodPicker({
  value,
  onChange,
}: {
  value: PaymentMethod
  onChange: (next: PaymentMethod) => void
}) {
  const { t } = useTranslation()

  return (
    <fieldset>
      <legend className="mb-2 block text-[11px] font-medium tracking-[0.18em] text-ink-soft uppercase">
        {t('payment.method.label')}
      </legend>

      <div className="grid grid-cols-1 gap-2.5 min-[380px]:grid-cols-2 lg:grid-cols-4">
        {PAYMENT_METHODS.map((option) => (
          <label
            key={option}
            className={
              'flex cursor-pointer items-center gap-2.5 rounded-[10px] border px-3.5 py-3 text-sm transition-colors ' +
              (value === option
                ? 'border-mocha bg-mocha/10 text-ink'
                : 'border-cream-line bg-cream-field text-ink-soft hover:border-mocha/50')
            }
          >
            <input
              type="radio"
              name="payment_method"
              value={option}
              checked={value === option}
              onChange={() => onChange(option)}
              className="peer sr-only"
            />

            <span
              aria-hidden
              className={
                'flex size-[15px] shrink-0 items-center justify-center rounded-full border transition-colors ' +
                'peer-focus-visible:ring-2 peer-focus-visible:ring-mocha/40 ' +
                (value === option ? 'border-mocha' : 'border-cream-line')
              }
            >
              {value === option && <span className="size-[7px] rounded-full bg-mocha" />}
            </span>

            <span className="hyphens-auto min-w-0 break-words">
              {t(`payment.method.${option}`)}
            </span>
          </label>
        ))}
      </div>
    </fieldset>
  )
}

/* ------------------------------------------------------------------ */

/*
| الحقول هون مش من components/Field: هديك مبنية لشاشات المصادقة
| (تسمية بحروف كبيرة متباعدة، أيقونة داخلية، زر إظهار). المرجع
| والملاحظات حقول اختيارية بشكل أهدأ، والشارة "اختياري" جزء من
| التسمية عشان العميل ما يظن إنه لازم يعبّيها.
*/
function FieldShell({
  id,
  label,
  children,
  hint,
}: {
  id: string
  label: string
  children: React.ReactNode
  hint?: string
}) {
  const { t } = useTranslation()

  return (
    <div className="mt-5">
      <label
        htmlFor={id}
        className="mb-2 flex items-center gap-2 text-[11px] font-medium tracking-[0.18em] text-ink-soft uppercase"
      >
        {label}
        <span className="rounded-full bg-cream-field px-2 py-0.5 text-[9.5px] tracking-[0.1em] text-greige">
          {t('payment.optional')}
        </span>
      </label>

      {children}

      {hint && <p className="mt-1.5 text-[11.5px] text-ink-soft/80">{hint}</p>}
    </div>
  )
}

const INPUT_CLASS =
  'w-full rounded-[10px] border border-cream-line bg-cream-field px-4 py-3 text-sm text-ink ' +
  'placeholder:text-placeholder shadow-[inset_0_1px_2px_rgba(60,48,38,0.05)] ' +
  'transition-all duration-200 focus:border-mocha/60 focus:outline-none focus:ring-[3px] focus:ring-mocha/18'

function TextField({
  id,
  label,
  placeholder,
  maxLength,
  value,
  onChange,
}: {
  id: string
  label: string
  placeholder: string
  maxLength: number
  value: string
  onChange: (next: string) => void
}) {
  return (
    <FieldShell id={id} label={label}>
      <input
        id={id}
        type="text"
        /* المراجع البنكية لاتينية دائماً — شوف ltrValue في components/Field */
        dir="ltr"
        placeholder={placeholder}
        maxLength={maxLength}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className={`${INPUT_CLASS} rtl:text-right`}
      />
    </FieldShell>
  )
}

function TextArea({
  id,
  label,
  placeholder,
  maxLength,
  value,
  onChange,
}: {
  id: string
  label: string
  placeholder: string
  maxLength: number
  value: string
  onChange: (next: string) => void
}) {
  return (
    <FieldShell id={id} label={label}>
      <textarea
        id={id}
        rows={3}
        placeholder={placeholder}
        maxLength={maxLength}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className={`${INPUT_CLASS} resize-none`}
      />
    </FieldShell>
  )
}

/*
| حقل الملف. الـinput الحقيقي مخفي والتسمية هي الزر — المظهر
| الافتراضي لـ input[type=file] ما بينسّق ولا بينترجم، فالزر
| المرسوم بيحل الاثنين مع إبقاء سلوك المتصفح الأصلي.
*/
function ProofField({ file, onPick }: { file: File | null; onPick: (file: File | null) => void }) {
  const { t } = useTranslation()

  return (
    <FieldShell id="payment-proof" label={t('payment.proof')} hint={t('payment.proofHint')}>
      <div className="flex items-center gap-3">
        <label
          htmlFor="payment-proof"
          className="cursor-pointer rounded-[10px] border border-cream-line bg-cream-field px-4 py-2.5 text-[12px] tracking-[0.12em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
        >
          {t('payment.proofChoose')}
        </label>

        <input
          id="payment-proof"
          type="file"
          accept={PROOF_ACCEPT}
          onChange={(e) => onPick(e.target.files?.[0] ?? null)}
          className="sr-only"
        />

        {file && (
          <div className="flex min-w-0 items-center gap-2 text-[12.5px] text-ink-soft">
            <span className="bidi-auto truncate">{file.name}</span>

            <button
              type="button"
              onClick={() => onPick(null)}
              className="shrink-0 text-danger underline underline-offset-2"
            >
              {t('payment.proofRemove')}
            </button>
          </div>
        )}
      </div>
    </FieldShell>
  )
}

/* ------------------------------------------------------------------ */

/*
| الرجوع للخطط. السهم بيشير للخلف — يسار في الإنجليزي ويمين في
| العربي.
|
| القلب على الغلاف مش على الـsvg نفسه: لو حطّينا القلب والإزاحة على
| نفس العنصر بيصير الترتيب بينهم مهم وسهل ينكسر. الغلاف بيقلب النظام
| الإحداثي، والـsvg بيزيح جوّاه بلا ما يعرف باتجاه الصفحة.
*/
function BackToPlans({ onClick }: { onClick: () => void }) {
  const { t } = useTranslation()

  return (
    <button
      type="button"
      onClick={onClick}
      className="group flex items-center gap-2.5 rounded-[10px] border border-cream-line/70 bg-surface/70 px-3.5 py-2.5 text-[11.5px] tracking-[0.12em] text-ink-soft uppercase backdrop-blur-xl transition-colors hover:border-mocha/60 hover:text-ink sm:px-4 sm:text-[12px] sm:tracking-[0.14em]"
    >
      <span aria-hidden className="inline-flex rtl:-scale-x-100">
        <svg
          className="size-4 transition-transform duration-250 group-hover:-translate-x-1"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth={1.5}
        >
          <path d="M20 12H5m5.5-5.5L4.5 12l6 5.5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
      </span>

      {t('payment.backToPlans')}
    </button>
  )
}
