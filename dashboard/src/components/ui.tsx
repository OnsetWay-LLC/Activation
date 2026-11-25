import type { ButtonHTMLAttributes, InputHTMLAttributes, ReactNode } from 'react'

/* ------------------------------------------------------------------ */
/* Button                                                              */
/* ------------------------------------------------------------------ */

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
  variant?: 'primary' | 'secondary' | 'ghost'
  loading?: boolean
}

export function Button({
  variant = 'primary',
  loading = false,
  className = '',
  disabled,
  children,
  ...rest
}: ButtonProps) {
  const base =
    'inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm ' +
    'transition-colors disabled:cursor-not-allowed disabled:opacity-45 ' +
    'focus:outline-none focus-visible:ring-2 focus-visible:ring-mocha/35'

  const variants = {
    /* موكا زي زر تسجيل الدخول — لون الإجراء الأساسي في كل التطبيق */
    primary: 'bg-mocha text-white hover:bg-mocha-dark',
    secondary: 'border border-line bg-surface text-charcoal hover:bg-sand/50',
    ghost: 'text-muted hover:bg-sand/50 hover:text-charcoal',
  } as const

  return (
    <button
      className={`${base} ${variants[variant]} ${className}`}
      disabled={disabled || loading}
      {...rest}
    >
      {loading && (
        <span
          aria-hidden
          className="size-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"
        />
      )}
      {children}
    </button>
  )
}

/* ------------------------------------------------------------------ */
/* Input                                                               */
/* ------------------------------------------------------------------ */

export function Input({ className = '', ...rest }: InputHTMLAttributes<HTMLInputElement>) {
  return (
    <input
      className={
        'w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal ' +
        'placeholder:text-placeholder focus:border-mocha/60 focus:outline-none ' +
        `focus:ring-2 focus:ring-mocha/20 ${className}`
      }
      {...rest}
    />
  )
}

/* ------------------------------------------------------------------ */
/* Card                                                                */
/* ------------------------------------------------------------------ */

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return (
    <div className={`rounded-[var(--radius-card)] border border-line bg-surface ${className}`}>
      {children}
    </div>
  )
}

/* ------------------------------------------------------------------ */
/* StatusPill                                                          */
/* ------------------------------------------------------------------ */

/*
| الألوان مشتقة من نفس العائلة الترابية عشان ما تكسر هوية Velora.
| الدلالة محمولة بالنص كمان مش باللون وحده — مهم لعمى الألوان.
*/

const STATUS_TONE: Record<string, string> = {
  completed: 'bg-success/12 text-success border-success/25',
  processing: 'bg-warning/12 text-warning border-warning/25',
  pending: 'bg-sand text-charcoal border-taupe/50',
  expired: 'bg-soft-gray/40 text-muted border-greige/40',
  failed: 'bg-danger/12 text-danger border-danger/25',
  not_generated: 'bg-ivory text-greige border-line',
}

const STATUS_LABEL: Record<string, string> = {
  completed: 'Activated',
  processing: 'Provisioning',
  pending: 'Link active',
  expired: 'Expired',
  failed: 'Failed',
  not_generated: 'Not generated',
}

export function StatusPill({ status }: { status: string }) {
  const tone = STATUS_TONE[status] ?? 'bg-ivory text-muted border-line'
  const label = STATUS_LABEL[status] ?? status

  return (
    <span
      className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${tone}`}
    >
      {label}
    </span>
  )
}

/* ------------------------------------------------------------------ */
/* Feedback states                                                     */
/* ------------------------------------------------------------------ */

export function EmptyState({ title, hint }: { title: string; hint?: string }) {
  return (
    <div className="px-6 py-16 text-center">
      <p className="font-display text-lg text-charcoal">{title}</p>
      {hint && <p className="mt-1.5 text-sm text-muted">{hint}</p>}
    </div>
  )
}

export function ErrorState({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <div className="px-6 py-14 text-center">
      <p className="font-display text-lg text-danger">Could not load</p>
      <p className="mx-auto mt-1.5 max-w-md text-sm text-muted">{message}</p>
      {onRetry && (
        <Button variant="secondary" className="mt-5" onClick={onRetry}>
          Try again
        </Button>
      )}
    </div>
  )
}

export function TableSkeleton({ rows = 6, cols = 5 }: { rows?: number; cols?: number }) {
  return (
    <div className="divide-y divide-line">
      {Array.from({ length: rows }).map((_, r) => (
        <div key={r} className="flex gap-4 px-6 py-4">
          {Array.from({ length: cols }).map((_, c) => (
            <div
              key={c}
              className="h-4 flex-1 animate-pulse rounded bg-sand"
              style={{ animationDelay: `${(r * cols + c) * 35}ms` }}
            />
          ))}
        </div>
      ))}
    </div>
  )
}
