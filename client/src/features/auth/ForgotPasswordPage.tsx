import { useState, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Field, SubmitButton } from '@/components/Field'
import { MailIcon } from '@/components/icons'
import { forgotErrorKey, requestPasswordReset } from './api'

/*
| طلب رابط إعادة تعيين.
|
| الباك إند بيرجّع نفس الرد سواء كان البريد مسجّل أو لا — عشان ما
| تصير النقطة أداة تعدّ من عنده حساب. فالشاشة بتعرض نفس رسالة
| النجاح في الحالتين، والنص مكتوب بصيغة شرطية ("إن كان لهذا البريد
| حساب") عشان ما يكون تضليلاً.
|
| المدة من SALON_RESET_PASSWORD_TTL — نفس المصدر اللي بيحسب منه
| السيرفر expires_at. لو تغيّرت هناك، لازم تتغيّر هون.
*/

const RESET_TTL_MINUTES = 30

export default function ForgotPasswordPage() {
  const { t } = useTranslation()

  const [email, setEmail] = useState('')
  const [errorKey, setErrorKey] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [sentTo, setSentTo] = useState<string | null>(null)

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setErrorKey(null)

    const value = email.trim()
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      setErrorKey('validation.email')
      return
    }

    setBusy(true)

    try {
      await requestPasswordReset(value)
      setSentTo(value.toLowerCase())
    } catch (err) {
      setErrorKey(forgotErrorKey(err))
    } finally {
      setBusy(false)
    }
  }

  if (sentTo) {
    return (
      <AuthLayout
        title={t('forgot.sentTitle')}
        /* عزل ثنائي الاتجاه حول البريد — شوف RegisterPage */
        subtitle={t('forgot.sentBody', { email: '\u2068' + sentTo + '\u2069' })}
      >
        <div className="text-center">
          <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-success/12 text-success">
            <MailIcon className="size-7" />
          </span>

          <p className="mx-auto mt-6 max-w-[24rem] text-[13px] leading-relaxed text-ink-soft/90">
            {t('forgot.sentHint', { minutes: RESET_TTL_MINUTES })}
          </p>

          <Link
            to="/login"
            className="mt-8 inline-flex items-center justify-center rounded-[10px] border border-cream-line bg-cream-field px-6 py-3 text-[12.5px] tracking-[0.18em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
          >
            {t('forgot.back')}
          </Link>
        </div>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout title={t('forgot.title')} subtitle={t('forgot.subtitle')}>
      <form onSubmit={onSubmit} noValidate>
        <Field
          id="email"
          label={t('login.email')}
          type="email"
          inputMode="email"
          placeholder={t('login.emailPlaceholder')}
          autoComplete="username"
          maxLength={190}
          ltrValue
          icon={<MailIcon />}
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          required
        />

        {errorKey && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {t(errorKey)}
          </p>
        )}

        <SubmitButton loading={busy}>{t('forgot.submit')}</SubmitButton>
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
