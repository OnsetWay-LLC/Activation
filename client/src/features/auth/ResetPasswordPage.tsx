import { useState, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useSearchParams } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Field, SubmitButton } from '@/components/Field'
import { LockIcon } from '@/components/icons'
import { PasswordChecklist } from '@/components/PasswordChecklist'
import { resetErrorKey, resetPassword } from './api'
import { passwordMeetsRules } from './passwordRules'

/*
|--------------------------------------------------------------------------
| Reset Password
|--------------------------------------------------------------------------
|
| الرابط جاي من الإيميل بالشكل:
|   /reset-password?token=...&email=...
|
| الاثنان لازمان — السيرفر بيطابق التوكن مع البريد، فتوكن صالح مع
| بريد غيره بينرفض. بلاهم ما في إشي نعمله، فبنعرض حالة "رابط غير
| صالح" فوراً بدل نموذج بيفشل بعد التعبئة.
|
*/

export default function ResetPasswordPage() {
  const { t } = useTranslation()
  const [params] = useSearchParams()

  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''

  const [password, setPassword] = useState('')
  const [confirm, setConfirm] = useState('')
  const [errorKey, setErrorKey] = useState<string | null>(null)
  const [fieldError, setFieldError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(false)

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setErrorKey(null)
    setFieldError(null)

    if (!passwordMeetsRules(password)) {
      setFieldError('validation.passwordWeak')
      return
    }

    if (password !== confirm) {
      setFieldError('reset.errors.mismatch')
      return
    }

    setBusy(true)

    try {
      await resetPassword({ email, token, password, passwordConfirmation: confirm })
      setDone(true)
    } catch (err) {
      setErrorKey(resetErrorKey(err))
    } finally {
      setBusy(false)
    }
  }

  /* ---------------------------------------------------------------- */

  /* الرابط ناقص — ما في داعي نعرض نموذجاً بيفشل حتماً */
  if (!token || !email) {
    return (
      <Outcome
        tone="danger"
        title={t('reset.invalidTitle')}
        body={t('reset.invalidBody')}
        actionTo="/forgot-password"
        actionLabel={t('reset.requestNew')}
      />
    )
  }

  if (done) {
    return (
      <Outcome
        tone="success"
        title={t('reset.doneTitle')}
        body={t('reset.doneBody')}
        actionTo="/login"
        actionLabel={t('login.submit')}
      />
    )
  }

  return (
    <AuthLayout
      title={t('reset.title')}
      /* عزل ثنائي الاتجاه حول البريد — شوف RegisterPage */
      subtitle={t('reset.subtitle', { email: '\u2068' + email + '\u2069' })}
    >
      <form onSubmit={onSubmit} noValidate>
        <Field
          id="password"
          label={t('reset.password')}
          placeholder={t('reset.passwordPlaceholder')}
          autoComplete="new-password"
          ltrValue
          revealable
          icon={<LockIcon />}
          value={password}
          error={fieldError === 'validation.passwordWeak' ? t(fieldError) : undefined}
          onChange={(e) => {
            setPassword(e.target.value)
            setFieldError(null)
          }}
          required
        />

        <PasswordChecklist value={password} />

        <Field
          id="password_confirmation"
          label={t('reset.confirm')}
          placeholder={t('reset.confirmPlaceholder')}
          autoComplete="new-password"
          ltrValue
          revealable
          icon={<LockIcon />}
          value={confirm}
          error={fieldError === 'reset.errors.mismatch' ? t(fieldError) : undefined}
          onChange={(e) => {
            setConfirm(e.target.value)
            setFieldError(null)
          }}
          required
        />

        {errorKey && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {t(errorKey)}
          </p>
        )}

        <SubmitButton loading={busy}>{t('reset.submit')}</SubmitButton>
      </form>

      <p className="mt-7 border-t border-cream-line/70 pt-6 text-center text-[13.5px] text-ink-soft">
        <Link
          to="/login"
          className="text-ink underline decoration-mocha/45 underline-offset-4 transition-colors hover:decoration-mocha"
        >
          {t('forgot.back')}
        </Link>
      </p>
    </AuthLayout>
  )
}

/* ------------------------------------------------------------------ */

/*
| حالة نهائية — نجاح أو رابط مكسور. نفس البنية للاثنين، والفرق
| باللون والأيقونة فقط، عشان ما ينكرّر التخطيط مرتين.
*/
function Outcome({
  tone,
  title,
  body,
  actionTo,
  actionLabel,
}: {
  tone: 'success' | 'danger'
  title: string
  body: string
  actionTo: string
  actionLabel: string
}) {
  return (
    <AuthLayout title={title} subtitle={body}>
      <div className="text-center">
        <span
          className={
            'mx-auto flex size-14 items-center justify-center rounded-full ' +
            (tone === 'success' ? 'bg-success/12 text-success' : 'bg-danger/12 text-danger')
          }
        >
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
        </span>

        <Link
          to={actionTo}
          className="mt-8 inline-flex items-center justify-center rounded-[10px] border border-cream-line bg-cream-field px-6 py-3 text-[12.5px] tracking-[0.18em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
        >
          {actionLabel}
        </Link>
      </div>
    </AuthLayout>
  )
}
