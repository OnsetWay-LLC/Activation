import type { ReactNode } from 'react'

/*
| مربع اختيار بهوية التصميم المرجعي: مربع موكا مملوء عند التحديد
| مع علامة بيضا، وحدّ كريمي وهو فاضي.
|
| الـ input الحقيقي موجود بس مخفي بصرياً (sr-only) — فالتنقل بالكيبورد
| والقراءة الصوتية بيشتغلوا زي أي checkbox عادي، بلا ما نعيد بناء
| سلوكهم يدوياً.
*/

export function Checkbox({
  id,
  checked,
  onChange,
  children,
}: {
  id: string
  checked: boolean
  onChange: (next: boolean) => void
  children: ReactNode
}) {
  return (
    <label htmlFor={id} className="flex cursor-pointer items-center gap-2.5 select-none">
      <input
        id={id}
        type="checkbox"
        checked={checked}
        onChange={(e) => onChange(e.target.checked)}
        className="peer sr-only"
      />

      <span
        aria-hidden
        className={
          'flex size-[17px] shrink-0 items-center justify-center rounded-[4px] border ' +
          'transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-mocha/40 ' +
          (checked ? 'border-mocha bg-mocha' : 'border-cream-line bg-cream-field')
        }
      >
        {checked && (
          <svg viewBox="0 0 12 12" className="size-2.5" fill="none" stroke="white" strokeWidth={2}>
            <path d="M2 6.2 4.6 8.8 10 3.4" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
        )}
      </span>

      <span className="text-[13px] text-ink-soft">{children}</span>
    </label>
  )
}
