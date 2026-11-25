import { useState, type InputHTMLAttributes, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { EyeIcon } from './icons'

/*
| حقل بأيقونة داخلية — التسمية فوق بحروف كبيرة متباعدة كما في تصميم
| Velora، والأيقونة داخل الإطار عند بداية السطر.
|
| كل المسافات والمواضع منطقية (start / end / ps / pe) مش يمين ويسار
| حرفيين: نفس الملف بيخدم الإنجليزي والعربي، والمتصفح بيقلب الجهة
| حسب dir على <html>.
|
| الحقول السرّية بتاخد زر إظهار/إخفاء. الزر type="button" عن قصد عشان
| ما يرسل النموذج، و aria-label بتتغيّر مع الحالة عشان قارئ الشاشة
| يعرف شو رح يصير.
*/

type FieldProps = InputHTMLAttributes<HTMLInputElement> & {
  label: string
  icon?: ReactNode
  hint?: string
  error?: string
  revealable?: boolean
  /**
   * القيمة لاتينية دائماً (بريد · هاتف · كلمة مرور).
   *
   * بلا dir="ltr" خوارزمية الاتجاه بتحرّك الرموز المحايدة (@ و . و +)
   * لأطراف غلط في الوضع العربي — "you@example.com" بتنقلب لـ
   * "com.example@you" بصرياً. مع dir="ltr" النص بيرتّب صح، و
   * rtl:text-right بترجّعه لحافّة الحقل الصحيحة.
   */
  ltrValue?: boolean
}

export function Field({
  label,
  icon,
  hint,
  error,
  revealable = false,
  ltrValue = false,
  id,
  type = 'text',
  className = '',
  ...rest
}: FieldProps) {
  const { t, i18n } = useTranslation()
  const [revealed, setRevealed] = useState(false)

  /*
    dir="ltr" على الحقل نفسه بيقلب معنى ps/pe داخله: بيصيروا يسار
    ويمين بدل بداية ونهاية، بينما الأيقونة جارته بتتموضع باتجاه
    الصفحة. النتيجة كانت النص بيمر فوق الأيقونة في العربي.

    فلهاي الحقول منستخدم جهات صريحة محسوبة من اتجاه اللغة، مش
    خصائص منطقية بتقرأ اتجاه عنصر غير الاتجاه اللي بدنا إياه.
  */
  const rtl = i18n.dir() === 'rtl'

  const iconPad = ltrValue ? (rtl ? 'pr-10 ' : 'pl-10 ') : 'ps-10 '
  const flatPad = ltrValue ? (rtl ? 'pr-4 ' : 'pl-4 ') : 'ps-4 '
  const revealPad = ltrValue ? (rtl ? 'pl-11 ' : 'pr-11 ') : 'pe-11 '
  const plainPad = ltrValue ? (rtl ? 'pl-4 ' : 'pr-4 ') : 'pe-4 '

  const inputType = revealable ? (revealed ? 'text' : 'password') : type
  const describedBy = error ? `${id}-error` : hint ? `${id}-hint` : undefined

  return (
    <div className="mt-5 first:mt-0">
      <label
        htmlFor={id}
        className="mb-2 block text-[11px] font-medium tracking-[0.18em] text-ink-soft uppercase"
      >
        {label}
      </label>

      <div className="relative">
        {icon && (
          <span className="pointer-events-none absolute top-1/2 start-3.5 -translate-y-1/2 text-ink-soft/70">
            {icon}
          </span>
        )}

        <input
          id={id}
          type={inputType}
          dir={ltrValue ? 'ltr' : undefined}
          aria-invalid={error ? true : undefined}
          aria-describedby={describedBy}
          className={
            'w-full rounded-[10px] border bg-cream-field py-3 text-sm text-ink ' +
            'placeholder:text-placeholder focus:outline-none ' +
            'transition-all duration-200 focus:ring-[3px] focus:ring-mocha/18 ' +
            'shadow-[inset_0_1px_2px_rgba(60,48,38,0.05)] focus:shadow-[0_2px_10px_-4px_rgba(60,48,38,0.25)] ' +
            (ltrValue && rtl ? 'text-right ' : '') +
            (icon ? iconPad : flatPad) +
            (revealable ? revealPad : plainPad) +
            (error ? 'border-danger/50 ' : 'border-cream-line focus:border-mocha/60 ') +
            className
          }
          {...rest}
        />

        {revealable && (
          <button
            type="button"
            onClick={() => setRevealed((v) => !v)}
            aria-label={revealed ? t('common.hidePassword') : t('common.showPassword')}
            className="absolute top-1/2 end-3 -translate-y-1/2 text-ink-soft/70 transition-colors hover:text-ink"
          >
            <EyeIcon open={revealed} />
          </button>
        )}
      </div>

      {error ? (
        <p id={`${id}-error`} className="mt-1.5 text-xs text-danger">
          {error}
        </p>
      ) : hint ? (
        <p id={`${id}-hint`} className="mt-1.5 text-xs text-ink-soft/80">
          {hint}
        </p>
      ) : null}
    </div>
  )
}

/* ------------------------------------------------------------------ */

/*
| زر الإجراء الأساسي في شاشات المصادقة — عريض بالكامل، موكا، والسهم
| بينزلق للأمام عند المرور.
|
| "للأمام" مش "يمين": في العربي السهم بيشير لليسار وبينزلق لليسار.
| القلب على الغلاف مش على الـsvg نفسه — لو حطّينا القلب والإزاحة على
| نفس العنصر بيصير الترتيب بينهم مهم وسهل ينكسر. الغلاف بيقلب النظام
| الإحداثي، والـsvg بيزيح جوّاه بلا ما يعرف باتجاه الصفحة.
*/
export function SubmitButton({
  children,
  loading = false,
  disabled = false,
}: {
  children: ReactNode
  loading?: boolean
  disabled?: boolean
}) {
  return (
    <button
      type="submit"
      disabled={disabled || loading}
      className={
        'group mt-7 flex w-full items-center justify-center gap-3 rounded-[10px] ' +
        'bg-mocha py-[15px] text-[12.5px] tracking-[0.18em] text-white uppercase ' +
        'transition-all duration-250 hover:bg-mocha-dark ' +
        'shadow-[0_6px_18px_-8px_rgba(122,98,79,0.75)] hover:shadow-[0_10px_26px_-8px_rgba(122,98,79,0.8)] ' +
        'disabled:cursor-not-allowed disabled:opacity-55 ' +
        'focus:outline-none focus-visible:ring-2 focus-visible:ring-mocha/40'
      }
    >
      {loading ? (
        <span className="size-4 animate-spin rounded-full border-2 border-ivory/70 border-t-transparent" />
      ) : null}

      {children}

      {!loading && (
        <span aria-hidden className="inline-flex rtl:-scale-x-100">
          <svg
            className="size-4 transition-transform duration-250 group-hover:translate-x-1.5"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.5}
          >
            <path
              d="M4 12h15m-5.5-5.5L19.5 12 13.5 17.5"
              strokeLinecap="round"
              strokeLinejoin="round"
            />
          </svg>
        </span>
      )}
    </button>
  )
}
