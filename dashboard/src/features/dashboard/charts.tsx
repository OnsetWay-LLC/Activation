/*
|--------------------------------------------------------------------------
| Charts
|--------------------------------------------------------------------------
|
| SVG محسوب بدل مكتبة رسم. المطلوب هون شكلان بس — مساحة وحلقة — وأي
| مكتبة (recharts ~100KB، chart.js ~70KB) بتجيب معها نظام محاور
| وتلميحات وثيمات ما بنستخدم منه شي.
|
*/

const CURRENCY = 'JOD'

export function formatMoney(value: string | number): string {
  const n = typeof value === 'string' ? Number(value) : value
  if (!Number.isFinite(n)) return `0.00 ${CURRENCY}`
  return `${n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${CURRENCY}`
}

/* ------------------------------------------------------------------ */
/* Revenue area chart                                                  */
/* ------------------------------------------------------------------ */

export function RevenueChart({
  data,
}: {
  data: Array<{ month: string; revenue: string }>
}) {
  const values = data.map((d) => Number(d.revenue) || 0)
  const max = Math.max(...values, 1) /* 1 يمنع القسمة على صفر لما تكون كل القيم صفر */
  const allZero = values.every((v) => v === 0)

  const W = 600
  const H = 180
  const PAD_Y = 14

  const stepX = data.length > 1 ? W / (data.length - 1) : W
  const toY = (v: number) => H - PAD_Y - (v / max) * (H - PAD_Y * 2)

  const points = values.map((v, i) => [i * stepX, toY(v)] as const)

  /*
  | منحنى ناعم بمماسات أفقية — بيتجنّب الزوايا الحادة اللي بتوحي
  | بتغيّر مفاجئ مش موجود في البيانات.
  */
  const line = points
    .map(([x, y], i) => {
      if (i === 0) return `M ${x} ${y}`
      const [px, py] = points[i - 1]
      const cx = (px + x) / 2
      return `C ${cx} ${py}, ${cx} ${y}, ${x} ${y}`
    })
    .join(' ')

  const area = `${line} L ${W} ${H} L 0 ${H} Z`

  return (
    <div className="relative">
      <svg viewBox={`0 0 ${W} ${H}`} className="w-full" preserveAspectRatio="none" height={H}>
        <defs>
          <linearGradient id="revenue-fill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stopColor="var(--color-mocha)" stopOpacity={0.22} />
            <stop offset="100%" stopColor="var(--color-mocha)" stopOpacity={0} />
          </linearGradient>
        </defs>

        {/* خطوط إرشادية أفقية */}
        {[0.25, 0.5, 0.75].map((f) => (
          <line
            key={f}
            x1={0}
            x2={W}
            y1={PAD_Y + f * (H - PAD_Y * 2)}
            y2={PAD_Y + f * (H - PAD_Y * 2)}
            stroke="var(--color-line)"
            strokeWidth={1}
            strokeDasharray="3 5"
          />
        ))}

        {!allZero && <path d={area} fill="url(#revenue-fill)" />}

        <path
          d={line}
          fill="none"
          stroke="var(--color-mocha)"
          strokeWidth={2}
          strokeLinecap="round"
          strokeLinejoin="round"
          vectorEffect="non-scaling-stroke"
        />

        {points.map(([x, y], i) => (
          <circle
            key={i}
            cx={x}
            cy={y}
            r={3}
            fill="white"
            stroke="var(--color-mocha)"
            strokeWidth={2}
            vectorEffect="non-scaling-stroke"
          />
        ))}
      </svg>

      <div className="mt-2 flex justify-between px-0.5">
        {data.map((d) => (
          <span key={d.month} className="text-[11px] text-greige">
            {d.month}
          </span>
        ))}
      </div>

      {allZero && (
        <p className="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-greige">
          No revenue recorded in this period
        </p>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */
/* Donut                                                               */
/* ------------------------------------------------------------------ */

export function DonutChart({
  segments,
  centerValue,
  centerLabel,
}: {
  segments: Array<{ label: string; value: number; color: string }>
  centerValue: number
  centerLabel: string
}) {
  const total = segments.reduce((sum, s) => sum + s.value, 0)

  const R = 54
  const STROKE = 15
  const circumference = 2 * Math.PI * R

  let offset = 0

  return (
    <div className="flex items-center gap-7">
      <div className="relative shrink-0">
        <svg viewBox="0 0 140 140" className="size-[140px] -rotate-90">
          <circle
            cx={70}
            cy={70}
            r={R}
            fill="none"
            stroke="var(--color-sand)"
            strokeWidth={STROKE}
          />

          {total > 0 &&
            segments.map((segment) => {
              const fraction = segment.value / total
              const dash = fraction * circumference
              const element = (
                <circle
                  key={segment.label}
                  cx={70}
                  cy={70}
                  r={R}
                  fill="none"
                  stroke={segment.color}
                  strokeWidth={STROKE}
                  strokeDasharray={`${dash} ${circumference - dash}`}
                  strokeDashoffset={-offset}
                  strokeLinecap="butt"
                />
              )
              offset += dash
              return element
            })}
        </svg>

        <div className="absolute inset-0 flex flex-col items-center justify-center">
          <span className="font-display text-2xl text-charcoal">{centerValue}</span>
          <span className="mt-0.5 text-[11px] font-medium tracking-wider text-greige uppercase">
            {centerLabel}
          </span>
        </div>
      </div>

      <ul className="min-w-0 flex-1 space-y-2.5">
        {segments.map((segment) => (
          <li key={segment.label} className="flex items-center gap-2.5 text-sm">
            <span
              className="size-2.5 shrink-0 rounded-full"
              style={{ backgroundColor: segment.color }}
            />
            <span className="min-w-0 flex-1 truncate text-muted">{segment.label}</span>
            <span className="text-charcoal tabular-nums">{segment.value}</span>
          </li>
        ))}
      </ul>
    </div>
  )
}
