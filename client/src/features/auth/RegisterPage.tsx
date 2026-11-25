import { useState, type FormEvent, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { AuthLayout } from '@/components/AuthLayout'
import { Field, SubmitButton } from '@/components/Field'
import { PasswordChecklist } from '@/components/PasswordChecklist'
import { LockIcon, MailIcon, PhoneIcon, PinIcon, SprigIcon, UserIcon } from '@/components/icons'
import { register, registerFailure } from './api'
import { passwordMeetsRules } from './passwordRules'

/*
|--------------------------------------------------------------------------
| Register
|--------------------------------------------------------------------------
|
| ستة حقول — مرآة لـ CreateRegistrationRequest:
|
|   name        required · max 150
|   business_name  required · max 150
|   address     required · max 255
|   email       required · email · max 190 · unique
|   phone       required · max 30
|   password    required · confirmed · 8+ · حالتان · رقم · رمز
|
| الحدود مكتوبة كـ maxLength على الحقول نفسها بدل رسالة خطأ: المتصفح
| بيمنع الزيادة أصلاً، فما بتوصل للسيرفر ولا بتحتاج ترجمة.
|
| التحقق المحلي بيمسك المطلوب والصيغة وقواعد كلمة المرور برسائل
| بلغة المستخدم. الباك إند بيضل المرجع — بس رسائله إنجليزية، فكل
| اللي ممكن نمسكه قبله منمسكه.
|
*/

/*
| الأقسام بتقسّم الحقول لثلاث مجموعات — النموذج المتواصل بيرهق.
|
| first بيلغي الهامش العلوي: الفراغ فوق أول قسم جاي من AuthLayout
| أصلاً، وإضافة هامش فوقه بتعمل فجوة مضاعفة قبل أول قسم بس.
*/
function SectionLabel({ children, first = false }: { children: ReactNode; first?: boolean }) {
  return (
    <div className={`flex items-center gap-3 ${first ? '' : 'mt-6'}`}>
      <span className="text-[11px] font-medium tracking-[0.2em] text-greige uppercase">
        {children}
      </span>
      <span aria-hidden className="h-px flex-1 bg-cream-line" />
    </div>
  )
}

type FieldName =
  | 'name'
  | 'business_name'
  | 'address'
  | 'email'
  | 'phone'
  | 'password'
  | 'password_confirmation'

const EMPTY: Record<FieldName, string> = {
  name: '',
  business_name: '',
  address: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
}

export default function RegisterPage() {
  const { t } = useTranslation()

  const [values, setValues] = useState(EMPTY)
  const [errors, setErrors] = useState<Partial<Record<FieldName, string>>>({})
  const [formError, setFormError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [sentTo, setSentTo] = useState<string | null>(null)

  function set(name: FieldName, value: string) {
    setValues((prev) => ({ ...prev, [name]: value }))

    /* الخطأ بينمسح مع أول حرف — إبقاؤه وأنت بتصلّح بيحسّ كعقاب */
    setErrors((prev) => (prev[name] ? { ...prev, [name]: undefined } : prev))
  }

  function validate(): Partial<Record<FieldName, string>> {
    const found: Partial<Record<FieldName, string>> = {}

    for (const name of Object.keys(EMPTY) as FieldName[]) {
      if (values[name].trim().length === 0) found[name] = t('validation.required')
    }

    /*
      فحص صيغة مبسّط عن قصد: الهدف يمسك الأخطاء الواضحة (بلا @ أو
      بلا نطاق) مش يطابق RFC 5322. السيرفر بيضل الحكم النهائي.
    */
    if (!found.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim())) {
      found.email = t('validation.email')
    }

    if (!found.password && !passwordMeetsRules(values.password)) {
      found.password = t('validation.passwordWeak')
    }

    if (!found.password_confirmation && values.password !== values.password_confirmation) {
      found.password_confirmation = t('register.errors.mismatch')
    }

    return found
  }

  async function onSubmit(event: FormEvent) {
    event.preventDefault()
    setFormError(null)

    const found = validate()

    if (Object.keys(found).length > 0) {
      setErrors(found)
      return
    }

    setBusy(true)

    try {
      const email = values.email.trim().toLowerCase()

      await register({
        name: values.name.trim(),
        business_name: values.business_name.trim(),
        address: values.address.trim(),
        email,
        phone: values.phone.trim(),
        password: values.password,
        password_confirmation: values.password_confirmation,
      })

      setSentTo(email)
    } catch (error) {
      const failure = registerFailure(error)

      setErrors({
        ...(failure.fields as Partial<Record<FieldName, string>>),
        ...Object.fromEntries(
          Object.entries(failure.fieldKeys).map(([name, key]) => [name, t(key)]),
        ),
      })

      setFormError(failure.formKey)
    } finally {
      setBusy(false)
    }
  }

  /* ---------------------------------------------------------------- */

  if (sentTo) {
    return (
      <AuthLayout
        title={t('register.success.title')}
        /*
          عزل ثنائي الاتجاه حول البريد: بلاه بينزلق النطاق لأول
          الجملة في العربي و "ali@shop.com" بتنقرا "shop.com@ali".
          FSI بيخلّي المتصفح يحدّد اتجاه المقطع من أول حرف قوي فيه.
        */
        subtitle={t('register.success.body', { email: '\u2068' + sentTo + '\u2069' })}
      >
        <div className="text-center">
          <span className="mx-auto flex size-14 items-center justify-center rounded-full bg-success/12 text-success">
            <MailIcon className="size-7" />
          </span>

          <p className="mx-auto mt-6 max-w-[24rem] text-[13px] leading-relaxed text-ink-soft/90">
            {t('register.success.hint')}
          </p>

          <Link
            to="/login"
            className="mt-8 inline-flex items-center justify-center rounded-[10px] border border-cream-line bg-cream-field px-6 py-3 text-[12.5px] tracking-[0.18em] text-ink uppercase transition-colors hover:border-mocha/60 hover:bg-sand/50"
          >
            {t('register.success.backToLogin')}
          </Link>
        </div>
      </AuthLayout>
    )
  }

  return (
    <AuthLayout longForm title={t('register.title')} subtitle={t('register.subtitle')}>
      <form onSubmit={onSubmit} noValidate>
        <SectionLabel first>{t('register.sections.you')}</SectionLabel>

        <div className="mt-4 grid gap-x-5 gap-y-4 md:grid-cols-3">
          <div>
            <Field
              id="name"
              label={t('register.name')}
              placeholder={t('register.namePlaceholder')}
              autoComplete="name"
              maxLength={150}
              icon={<UserIcon />}
              value={values.name}
              error={errors.name}
              onChange={(e) => set('name', e.target.value)}
              required
            />
          </div>

          <div>
            <Field
              id="phone"
              label={t('register.phone')}
              type="tel"
              inputMode="tel"
              placeholder={t('register.phonePlaceholder')}
              autoComplete="tel"
              maxLength={30}
              ltrValue
              icon={<PhoneIcon />}
              value={values.phone}
              error={errors.phone}
              onChange={(e) => set('phone', e.target.value)}
              required
            />
          </div>

          <div>
            <Field
              id="email"
              label={t('register.email')}
              type="email"
              inputMode="email"
              placeholder={t('register.emailPlaceholder')}
              autoComplete="email"
              maxLength={190}
              ltrValue
              icon={<MailIcon />}
              value={values.email}
              error={errors.email}
              onChange={(e) => set('email', e.target.value)}
              required
            />
          </div>
        </div>

        {/* --------------------------------------------------- salon */}
        <SectionLabel>{t('register.sections.salon')}</SectionLabel>

        <div className="mt-4 grid gap-x-5 gap-y-4 sm:grid-cols-2">
          <div>
            <Field
              id="business_name"
              label={t('register.salonName')}
              placeholder={t('register.salonNamePlaceholder')}
              autoComplete="organization"
              maxLength={150}
              icon={<SprigIcon />}
              value={values.business_name}
              error={errors.business_name}
              onChange={(e) => set('business_name', e.target.value)}
              required
            />
          </div>

          <div>
            <Field
              id="address"
              label={t('register.address')}
              placeholder={t('register.addressPlaceholder')}
              autoComplete="street-address"
              maxLength={255}
              icon={<PinIcon />}
              value={values.address}
              error={errors.address}
              onChange={(e) => set('address', e.target.value)}
              required
            />
          </div>
        </div>

        {/* ------------------------------------------------ password */}
        <SectionLabel>{t('register.sections.security')}</SectionLabel>

        <div className="mt-4 grid gap-x-5 gap-y-4 sm:grid-cols-2">
          <div>
            <Field
              id="password"
              label={t('register.password')}
              placeholder={t('register.passwordPlaceholder')}
              autoComplete="new-password"
              ltrValue
              revealable
              icon={<LockIcon />}
              value={values.password}
              error={errors.password}
              onChange={(e) => set('password', e.target.value)}
              required
            />
          </div>

          <div>
            <Field
              id="password_confirmation"
              label={t('register.passwordConfirm')}
              placeholder={t('register.passwordConfirmPlaceholder')}
              autoComplete="new-password"
              ltrValue
              revealable
              icon={<LockIcon />}
              value={values.password_confirmation}
              error={errors.password_confirmation}
              onChange={(e) => set('password_confirmation', e.target.value)}
              required
            />
          </div>
        </div>

        {/*
          القائمة تحت الحقلين مش تحت الأول: الحقلان جنب بعض، ولو
          حطّيناها جوّا خانة كلمة المرور بترفع صفّ الشبكة كله وبيطلع
          فراغ فاضي جنب التأكيد.
        */}
        <PasswordChecklist value={values.password} />

        {formError && (
          <p role="alert" className="mt-4 text-sm text-danger">
            {t(formError)}
          </p>
        )}

        <SubmitButton loading={busy}>{t('register.submit')}</SubmitButton>
      </form>

      <p className="mt-6 border-t border-cream-line/70 pt-5 text-center text-[13.5px] text-ink-soft">
        {t('register.haveAccount')}{' '}
        <Link
          to="/login"
          className="text-ink underline decoration-mocha/45 underline-offset-4 transition-colors hover:decoration-mocha"
        >
          {t('register.signIn')}
        </Link>
      </p>
    </AuthLayout>
  )
}
