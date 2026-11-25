import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router-dom'
import { AppBar } from '@/components/AppBar'
import { ScenicBackground } from '@/components/ScenicBackground'
import { errorMessage } from '@/lib/api'
import { logout } from '@/features/auth/api'
import { rememberOrder } from '@/features/payment/api'
import { useStageGuard } from '@/features/journey/useStageGuard'
import { createOrder, createQuote, fetchPlans } from './api'
import { PlanCard } from './PlanCard'
import { BILLING_PERIODS, type BillingPeriod, type Plan } from './types'

/*
|--------------------------------------------------------------------------
| Plans
|--------------------------------------------------------------------------
|
| أول شاشة بعد الدخول. الخطوة الأولى في المسار:
|
|   الخطة → طلب أو عرض سعر → دفع → تفعيل من الأدمن → صالون
|
| مبدّل المدة فوق البطاقات مش داخل كل وحدة: المقارنة بين الخطط
| بتصير على نفس المدة، ومبدّل لكل بطاقة بيخلّي المقارنة مستحيلة.
|
*/

/*
| اختيار خطة مسموح قبل التفعيل فقط. عميل عنده صالون شغّال لو فتح
| /plans كان بيقدر ينشئ طلباً ثانياً لاشتراك عنده أصلاً.
*/
const SELECTABLE_STAGES = [
  'choose_plan',
  'quote_pending',
  'awaiting_payment',
  'payment_rejected',
] as const

export default function PlansPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()

  const guard = useStageGuard(SELECTABLE_STAGES)

  const [plans, setPlans] = useState<Plan[] | null>(null)
  const [failed, setFailed] = useState(false)
  const [period, setPeriod] = useState<BillingPeriod>('yearly')

  const [busyId, setBusyId] = useState<number | null>(null)
  const [error, setError] = useState<string | null>(null)
  const [quoteSent, setQuoteSent] = useState(false)

  useEffect(() => {
    let alive = true

    fetchPlans()
      .then((list) => alive && setPlans(list))
      .catch(() => alive && setFailed(true))

    return () => {
      alive = false
    }
  }, [])

  async function onSignOut() {
    await logout()
    navigate('/login', { replace: true })
  }

  /* الفعلان بيتشاركوا نفس دورة الانشغال والخطأ */
  async function run(planId: number, action: () => Promise<void>) {
    setError(null)
    setBusyId(planId)

    try {
      await action()
    } catch (err) {
      setError(errorMessage(err))
    } finally {
      setBusyId(null)
    }
  }

  /*
  | الطلب المباشر ما بيوقف على رسالة نجاح — بيكمّل للدفع فوراً.
  | الطلب لحاله ما بيعني إشي: حالته pending_payment، وترك العميل
  | على شاشة "تم" بيخلّيه يظن إنه خلص.
  |
  | rememberOrder لأنه ما في GET /client/orders/{id} — شوف
  | features/payment/api.ts.
  */
  function choose(planId: number) {
    return run(planId, async () => {
      const order = await createOrder(planId, period)
      rememberOrder(order)
      navigate(`/payment/${order.id}`)
    })
  }

  if (guard.state === 'checking') {
    return (
      <div className="relative min-h-screen">
        <ScenicBackground glow={false} />

        <div className="relative">
          <AppBar onSignOut={onSignOut} />

          <main className="mx-auto max-w-[1200px] px-5 py-12">
            <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
              {[0, 1, 2].map((i) => (
                <div
                  key={i}
                  className="h-[420px] animate-pulse rounded-[22px] border border-cream-line/50 bg-surface/40 backdrop-blur-xl"
                />
              ))}
            </div>
          </main>
        </div>
      </div>
    )
  }

  return (
    <div className="relative min-h-screen">
      {/* بلا توهّج: المحتوى بيملا العرض، والتوهّج المركزي بيعمل بقعة تحت بطاقة وحدة */}
      <ScenicBackground glow={false} />

      <div className="relative">
        <AppBar onSignOut={onSignOut} />

        <main data-page className="mx-auto max-w-[1200px] px-5 py-12">
          {quoteSent ? (
            <Done onBack={() => setQuoteSent(false)} />
          ) : (
            <>
              {/* ------------------------------------------ heading */}
              <div className="text-center">
                <h1 className="font-display text-[2.1rem] leading-tight text-ink sm:text-[2.6rem]">
                  {t('plans.title')}
                </h1>
                <p className="mx-auto mt-3 max-w-[30rem] text-[14px] leading-relaxed text-ink-soft">
                  {t('plans.subtitle')}
                </p>
              </div>

              {/* -------------------------------------------- period */}
              <div className="mt-8 flex justify-center">
                <div
                  role="tablist"
                  aria-label={t('plans.title')}
                  /*
                    flex-wrap مش inline-flex بسطر واحد: "Vierteljährlich"
                    بالألماني بتخلّي المجموعة 392px على شاشة 320 —
                    بتطلع من الطرفين. مع الالتفاف بتنزل لسطرين وبتضبط.

                    rounded-[22px] بدل rounded-full: بارتفاع سطر واحد
                    الشكل نفسه تماماً، وبسطرين بيضل مستطيل مدوّر
                    مقصود بدل كبسولة مشوّهة.
                  */
                  className="flex max-w-full flex-wrap justify-center gap-1 rounded-[22px] border border-cream-line/70 bg-surface/70 p-1 backdrop-blur-xl"
                >
                  {BILLING_PERIODS.map((option) => (
                    <button
                      key={option}
                      role="tab"
                      type="button"
                      aria-selected={period === option}
                      onClick={() => setPeriod(option)}
                      className={
                        'rounded-full px-4 py-2 text-[11.5px] tracking-[0.14em] uppercase transition-colors ' +
                        'focus:outline-none focus-visible:ring-2 focus-visible:ring-mocha/40 ' +
                        (period === option
                          ? 'bg-mocha text-white'
                          : 'text-ink-soft hover:bg-sand/50 hover:text-ink')
                      }
                    >
                      {t(`plans.period.${option}`)}
                    </button>
                  ))}
                </div>
              </div>

              {error && (
                <p role="alert" className="mt-6 text-center text-sm text-danger">
                  {error}
                </p>
              )}

              {/* --------------------------------------------- cards */}
              <div className="mt-10">
                {failed ? (
                  <Retry
                    message={t('plans.error')}
                    label={t('plans.retry')}
                    onRetry={() => {
                      setFailed(false)
                      setPlans(null)
                      fetchPlans()
                        .then(setPlans)
                        .catch(() => setFailed(true))
                    }}
                  />
                ) : plans === null ? (
                  <Skeleton />
                ) : plans.length === 0 ? (
                  <p className="text-center text-sm text-ink-soft">{t('plans.empty')}</p>
                ) : (
                  <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                    {plans.map((plan, index) => (
                      <PlanCard
                        key={plan.id}
                        plan={plan}
                        period={period}
                        index={index}
                        busy={busyId === plan.id}
                        onChoose={() => choose(plan.id)}
                        onQuote={(users, branches, warehouses) =>
                          run(plan.id, async () => {
                            await createQuote({
                              planId: plan.id,
                              users,
                              branches,
                              warehouses,
                              billingPeriod: period,
                            })
                            setQuoteSent(true)
                          })
                        }
                      />
                    ))}
                  </div>
                )}
              </div>
            </>
          )}
        </main>
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

/*
| نجاح عرض السعر. بياخد مكان الشبكة كلها بدل شريط فوقها: الفعل
| انتهى، وترك البطاقات معروضة بيغري بضغطة ثانية تعمل طلب مكرّر.
|
| الطلب المباشر ما إله حالة هون — بيكمّل لشاشة الدفع.
*/
function Done({ onBack }: { onBack: () => void }) {
  const { t } = useTranslation()

  return (
    <div className="mx-auto max-w-[30rem] rounded-[22px] border border-cream-line/70 bg-surface/75 p-10 text-center backdrop-blur-xl">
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

      <h2 className="mt-6 font-display text-[1.7rem] leading-tight text-ink">
        {t('plans.done.quoteTitle')}
      </h2>

      <p className="mt-3 text-[13.5px] leading-relaxed text-ink-soft">
        {t('plans.done.quoteBody')}
      </p>

      <button
        type="button"
        onClick={onBack}
        className="mt-8 rounded-[10px] border border-cream-line bg-cream-field px-6 py-3 text-[12px] tracking-[0.16em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
      >
        {t('plans.done.back')}
      </button>
    </div>
  )
}

function Retry({
  message,
  label,
  onRetry,
}: {
  message: string
  label: string
  onRetry: () => void
}) {
  return (
    <div className="text-center">
      <p className="text-sm text-danger">{message}</p>

      <button
        type="button"
        onClick={onRetry}
        className="mt-4 rounded-[10px] border border-cream-line bg-cream-field px-5 py-2.5 text-[11.5px] tracking-[0.14em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
      >
        {label}
      </button>
    </div>
  )
}

/*
| هياكل بنفس أبعاد البطاقة الحقيقية — بلاها الشبكة بتقفز لما توصل
| البيانات، والقفزة بتحس كخلل مش كتحميل.
*/
function Skeleton() {
  return (
    <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
      {[0, 1, 2].map((i) => (
        <div
          key={i}
          className="h-[420px] animate-pulse rounded-[22px] border border-cream-line/50 bg-surface/40 backdrop-blur-xl"
        />
      ))}
    </div>
  )
}
