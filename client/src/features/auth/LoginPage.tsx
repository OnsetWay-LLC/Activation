import { useState, type FormEvent } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, useNavigate } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Checkbox } from '@/components/Checkbox'
import { Field, SubmitButton } from '@/components/Field'
import { LockIcon, MailIcon } from '@/components/icons'
import { login, loginErrorKey } from './api'

/*
| شاشة الدخول لصاحب الصالون.
|
| "نسيت كلمة المرور؟" بتودّي لـ /forgot-password — النقطة موجودة
| في الباك إند (POST /api/client/forgot-password) بجدول توكنات
| منفصل عن توكنات الأدمن.
*/

export default function LoginPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [keepSignedIn, setKeepSignedIn] = useState(true)
  const [errorKey, setErrorKey] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setErrorKey(null)
    setBusy(true)

    try {
      /*
        keepSignedIn بتقرر localStorage مقابل sessionStorage — يعني
        بتضل مسجّل بعد إغلاق المتصفح أو لأ. شوف lib/api.ts.
      */
      await login(email.trim(), password, keepSignedIn)
      navigate('/', { replace: true })
    } catch (error) {
      setErrorKey(loginErrorKey(error))
    } finally {
      setBusy(false)
    }
  }

  return (
    <AuthLayout
      badge={t('common.audience')}
      title={t('login.title')}
      subtitle={t('login.subtitle')}
    >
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

        <Field
          id="password"
          label={t('login.password')}
          placeholder={t('login.passwordPlaceholder')}
          autoComplete="current-password"
          ltrValue
          revealable
          icon={<LockIcon />}
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          required
        />

        <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
          <Checkbox id="keep-signed-in" checked={keepSignedIn} onChange={setKeepSignedIn}>
            {t('login.remember')}
          </Checkbox>

          <Link
            to="/forgot-password"
            className="text-[13px] text-ink-soft underline underline-offset-4 transition-colors hover:text-ink"
          >
            {t('login.forgot')}
          </Link>
        </div>

        {errorKey && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {t(errorKey)}
          </p>
        )}

        <SubmitButton loading={busy}>{t('login.submit')}</SubmitButton>
      </form>

      {/*
        رابط التسجيل جوّا البطاقة مش تحتها: تحتها بينزل على الصورة
        وبيصير تبايُنه غير مضمون مع كل خلفية ووضع.
      */}
      <p className="mt-7 border-t border-cream-line/70 pt-6 text-center text-[13.5px] text-ink-soft">
        {t('login.noAccount')}{' '}
        <Link
          to="/register"
          className="text-ink underline decoration-mocha/45 underline-offset-4 transition-colors hover:decoration-mocha"
        >
          {t('login.createAccount')}
        </Link>
      </p>
    </AuthLayout>
  )
}
