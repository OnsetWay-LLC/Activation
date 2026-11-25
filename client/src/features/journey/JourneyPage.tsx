import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useNavigate } from 'react-router-dom'
import { AppBar } from '@/components/AppBar'
import { ScenicBackground } from '@/components/ScenicBackground'
import { logout } from '@/features/auth/api'
import { amount, CURRENCY_CODE } from '@/lib/money'
import { fetchStatus, type OnboardingStatus, type Stage } from './api'

/*
|--------------------------------------------------------------------------
| Journey
|--------------------------------------------------------------------------
|
| شاشة ما بعد الدخول. بتقول للعميل وين صار وشو الخطوة الجاية:
|
|   الخطة → طلب أو عرض سعر → دفع → تحقّق → تفعيل → صالون
|
| قبلها كانت /plans هي شاشة ما بعد الدخول — فعميل دافع ومستنّي
| التفعيل كان بيرجع يشوف الخطط من جديد، بلا أي إشارة إن طلبه ماشي.
|
| المرحلة بتيجي محسوبة من GET /client/status، والواجهة بترسمها بس.
|
*/

/* المراحل اللي بتتغيّر لحالها — بنسأل السيرفر كل شوي بدل ما ننتظر تحديث يدوي */
const LIVE_STAGES: Stage[] = ['activating', 'awaiting_activation', 'payment_review']

const POLL_MS = 8000

export default function JourneyPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()

  const [status, setStatus] = useState<OnboardingStatus | null>(null)
  const [failed, setFailed] = useState(false)
  const [entering, setEntering] = useState(false)
  const [enterError, setEnterError] = useState(false)

  const alive = useRef(true)

  const load = useCallback(async () => {
    try {
      const next = await fetchStatus()
      if (alive.current) {
        setStatus(next)
        setFailed(false)
      }
    } catch {
      if (alive.current) setFailed(true)
    }
  }, [])

  useEffect(() => {
    alive.current = true
    void load()

    return () => {
      alive.current = false
    }
  }, [load])

  /*
  | استطلاع دوري للمراحل المتحرّكة فقط.
  |
  | التفعيل بياخد دقيقة على الطابور، والتحقّق بياخد ساعات — الاثنان
  | بيتغيّروا بلا أي فعل من العميل. بلا استطلاع بيضل قاعد على شاشة
  | ساكنة ما بيعرف إذا خلصت.
  |
  | وبيوقف لما توصل مرحلة نهائية عشان ما نضل نضرب السيرفر بلا داعي.
  */
  useEffect(() => {
    if (!status || !LIVE_STAGES.includes(status.stage)) return

    const id = window.setInterval(() => void load(), POLL_MS)
    return () => window.clearInterval(id)
  }, [status, load])

  async function onSignOut() {
    await logout()
    navigate('/login', { replace: true })
  }

  /* المنتج نظام مستقل — منحوّل لرابطه، والدخول بيصير هناك بنفس البريد وكلمة المرور. */
  function onEnter() {
    const url = status?.product?.app_url
    if (!url) {
      setEnterError(true)
      return
    }

    setEnterError(false)
    setEntering(true)
    window.location.assign(url)
  }

  const stage = status?.stage
  const action = stage ? t(`journey.stage.${stage}.action`) : ''

  /* الفعل بيختلف مع المرحلة — كلها بتودّي لشاشة موجودة */
  function runAction() {
    if (stage === 'awaiting_payment' || stage === 'payment_rejected') {
      navigate(status?.order ? `/payment/${status.order.id}` : '/plans')
      return
    }

    navigate('/plans')
  }

  return (
    <div className="relative min-h-screen">
      <ScenicBackground glow={false} />

      <div className="relative">
        <AppBar onSignOut={onSignOut} />

        <main data-page className="mx-auto max-w-[680px] px-5 py-12">
          <div
            className="rounded-[22px] border border-cream-line/70 bg-surface/75 px-6 py-9 backdrop-blur-xl sm:px-10"
            style={{
              boxShadow:
                '0 1px 0 0 rgba(255,255,255,0.35) inset, 0 20px 50px -28px rgba(60,48,38,0.55)',
            }}
          >
            {status === null ? (
              <Skeleton />
            ) : (
              <>
                <StageMark stage={status.stage} />

                <h1 className="mt-6 text-center font-display text-[clamp(1.55rem,7vw,2.1rem)] leading-tight text-ink">
                  {t(`journey.stage.${status.stage}.title`)}
                </h1>

                <p className="mx-auto mt-3 max-w-[28rem] text-center text-[13.5px] leading-relaxed text-ink-soft">
                  {t(`journey.stage.${status.stage}.body`)}
                </p>

                {/*
                  سبب الرفض من الأدمن — نص حر بلغته. bidi-auto عشان
                  ما ينعكس آخره في الوضع العربي.
                */}
                {status.stage === 'payment_rejected' && status.payment?.rejection_reason && (
                  <p className="bidi-auto mx-auto mt-4 max-w-[28rem] rounded-[10px] border border-danger/25 bg-danger/8 px-4 py-3 text-center text-[13px] text-danger">
                    {status.payment.rejection_reason}
                  </p>
                )}

                <Summary status={status} />

                <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                  {status.ready ? (
                    <button
                      type="button"
                      onClick={onEnter}
                      disabled={entering}
                      className="flex items-center justify-center gap-3 rounded-[10px] bg-mocha px-7 py-[15px] text-[12.5px] tracking-[0.18em] text-white uppercase shadow-[0_6px_18px_-8px_rgba(122,98,79,0.75)] transition-all duration-250 hover:bg-mocha-dark disabled:cursor-not-allowed disabled:opacity-55"
                    >
                      {entering && (
                        <span className="size-4 animate-spin rounded-full border-2 border-white/70 border-t-transparent" />
                      )}
                      {entering
                        ? t('journey.entering', { product: status.product?.name ?? '' })
                        : t('journey.enter', { product: status.product?.name ?? '' })}
                    </button>
                  ) : (
                    action && (
                      <button
                        type="button"
                        onClick={runAction}
                        className="rounded-[10px] bg-mocha px-7 py-[15px] text-[12.5px] tracking-[0.18em] text-white uppercase shadow-[0_6px_18px_-8px_rgba(122,98,79,0.75)] transition-colors hover:bg-mocha-dark"
                      >
                        {action}
                      </button>
                    )
                  )}

                  <button
                    type="button"
                    onClick={() => void load()}
                    className="rounded-[10px] border border-cream-line bg-cream-field px-5 py-[13px] text-[12px] tracking-[0.14em] text-ink-soft uppercase transition-colors hover:border-mocha/60 hover:text-ink"
                  >
                    {t('journey.refresh')}
                  </button>
                </div>

                {(enterError || failed) && (
                  <p role="alert" className="mt-5 text-center text-sm text-danger">
                    {t('journey.enterFailed', { product: status?.product?.name ?? '' })}
                  </p>
                )}
              </>
            )}
          </div>
        </main>
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

/*
| علامة المرحلة. ثلاث نبرات بدل أيقونة لكل حالة:
|
|   ready              نجاح
|   *_failed/rejected  خطأ
|   الباقي             انتظار
|
| اللون مع الشكل مش اللون وحده — أصحاب عمى الألوان ما بيميّزوا
| دائرة خضرا عن حمرا.
*/
function StageMark({ stage }: { stage: Stage }) {
  const tone =
    stage === 'ready'
      ? 'success'
      : stage === 'activation_failed' || stage === 'payment_rejected'
        ? 'danger'
        : 'wait'

  const ring =
    tone === 'success'
      ? 'bg-success/12 text-success'
      : tone === 'danger'
        ? 'bg-danger/12 text-danger'
        : 'bg-cream-field text-greige'

  return (
    <span className={`mx-auto flex size-14 items-center justify-center rounded-full ${ring}`}>
      {tone === 'wait' ? (
        /* دائرة بتلفّ — المرحلة قيد التقدّم مش نهائية */
        <span className="size-6 animate-spin rounded-full border-2 border-current/35 border-t-current" />
      ) : (
        <svg
          viewBox="0 0 24 24"
          className="size-7"
          fill="none"
          stroke="currentColor"
          strokeWidth={1.5}
          aria-hidden
        >
          <circle cx="12" cy="12" r="9" />
          {tone === 'success' ? (
            <path d="m8 12.4 2.6 2.6L16 9.6" strokeLinecap="round" strokeLinejoin="round" />
          ) : (
            <path d="m9.2 9.2 5.6 5.6m0-5.6-5.6 5.6" strokeLinecap="round" />
          )}
        </svg>
      )}
    </span>
  )
}

/*
| ملخّص ما وصله العميل. بينعرض بس لما يكون في إشي يُعرض — عميل
| على choose_plan ما عنده طلب ولا اشتراك، وصندوق فاضي بيشوّش.
*/
function Summary({ status }: { status: OnboardingStatus }) {
  const { t } = useTranslation()

  const rows: Array<[string, string]> = []

  const planName = status.subscription?.plan_name ?? status.order?.plan_name
  if (planName) rows.push([t('journey.plan'), planName])

  if (status.order) {
    rows.push([t('journey.order'), `#${status.order.id}`])
    rows.push([
      t('journey.amount'),
      `${amount(status.order.final_price)} ${CURRENCY_CODE}`,
    ])
  }

  if (status.payment) {
    rows.push([t('journey.method'), t(`payment.method.${status.payment.method}`)])
  }

  if (rows.length === 0) return null

  return (
    <dl className="mx-auto mt-7 max-w-[26rem] space-y-2 rounded-[14px] border border-cream-line bg-cream-field/60 px-5 py-4">
      {rows.map(([label, value]) => (
        <div key={label} className="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5">
          <dt className="text-[11.5px] text-greige">{label}</dt>
          <dd className="bidi-auto text-[13px] text-ink">{value}</dd>
        </div>
      ))}
    </dl>
  )
}

function Skeleton() {
  return (
    <div className="animate-pulse">
      <div className="mx-auto size-14 rounded-full bg-cream-field" />
      <div className="mx-auto mt-6 h-7 w-56 rounded bg-cream-field" />
      <div className="mx-auto mt-4 h-4 w-72 rounded bg-cream-field" />
      <div className="mx-auto mt-7 h-24 max-w-[26rem] rounded-[14px] bg-cream-field" />
    </div>
  )
}
