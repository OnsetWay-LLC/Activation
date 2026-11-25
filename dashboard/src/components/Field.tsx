import { useState, type InputHTMLAttributes, type ReactNode } from 'react'
import { EyeIcon } from './icons'

/*
| حقل بأيقونة داخلية — التسمية فوق بحروف كبيرة متباعدة كما في تصميم
| Velora، والأيقونة داخل الإطار يسار.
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
}

export function Field({
  label,
  icon,
  hint,
  error,
  revealable = false,
  id,
  type = 'text',
  className = '',
  ...rest
}: FieldProps) {
  const [revealed, setRevealed] = useState(false)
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
          <span className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-soft/70">
            {icon}
          </span>
        )}

        <input
          id={id}
          type={inputType}
          aria-invalid={error ? true : undefined}
          aria-describedby={describedBy}
          className={
            'w-full rounded-[10px] border bg-cream-field py-3 text-sm text-ink ' +
            'placeholder:text-placeholder focus:outline-none ' +
            'transition-all duration-200 focus:ring-[3px] focus:ring-mocha/18 ' +
            'shadow-[inset_0_1px_2px_rgba(60,48,38,0.05)] focus:shadow-[0_2px_10px_-4px_rgba(60,48,38,0.25)] ' +
            (icon ? 'pl-10 ' : 'pl-4 ') +
            (revealable ? 'pr-11 ' : 'pr-4 ') +
            (error ? 'border-danger/50 ' : 'border-cream-line focus:border-mocha/60 ') +
            className
          }
          {...rest}
        />

        {revealable && (
          <button
            type="button"
            onClick={() => setRevealed((v) => !v)}
            aria-label={revealed ? 'Hide password' : 'Show password'}
            className="absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft/70 transition-colors hover:text-ink"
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
| زر الإجراء الأساسي في شاشات المصادقة — عريض بالكامل، فحمي غامق،
| والسهم بينزلق يمين عند المرور.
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
      /*
      | موكا مش أسود — لون الزر في التصميم المرجعي. والنص حروف كبيرة
      | متباعدة زي "LOG IN" و "CREATE ACCOUNT" هناك.
      */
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
        <svg
          className="size-4 transition-transform duration-250 group-hover:translate-x-1.5"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth={1.5}
          aria-hidden
        >
          <path
            d="M4 12h15m-5.5-5.5L19.5 12 13.5 17.5"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      )}
    </button>
  )
}
