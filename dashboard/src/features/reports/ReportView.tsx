import { useMemo, type ReactNode } from 'react'
import { Card } from '@/components/ui'
import { formatDate, formatDateTime } from '@/lib/date'
import { money } from '@/lib/money'
import type { ReportData } from './api'

/*
|--------------------------------------------------------------------------
| Report View
|--------------------------------------------------------------------------
|
| عارض واحد للتقارير الستة. الشكل بيفرق بين تقرير وتقرير — تقرير
| المدفوعات عنده تسع مفاتيح والعملاء خمسة — فبدل نوع ونسق لكل
| تقرير، منقرأ المفاتيح وقت التشغيل:
|
|   filters       شريط الفلاتر فوق
|   summary       بطاقات أرقام
|   generated_at  التذييل
|   مصفوفة        جدول، أعمدته من مفاتيح أول صف
|   كائن          بطاقة حقائق
|
| النتيجة إن أي مفتاح جديد بيضيفه الباك إند بيظهر لحاله بلا تعديل
| هون — وهاد بيهمّ لأن الخدمات الست بتتغيّر باستقلال عن بعض.
|
*/

/*
| مفاتيح نقدية مقابل عدّية. التمييز مهم: successful_payments عدد،
| average_payment مبلغ — والاثنان فيهم "payment".
*/
const MONEY_KEY =
  /(^|_)(revenue|amount|price)(_|$)|^(average|highest|lowest|total)_payment$/

const ISO_DATE = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/

/* المفاتيح اللي إلها مكان خاص — ما بتتكرّر كأقسام تحت */
const RESERVED = new Set(['filters', 'summary', 'generated_at'])

export function ReportView({
  data,
  title,
  actions,
}: {
  data: ReportData
  title: string
  actions?: ReactNode
}) {
  const sections = useMemo(
    () =>
      Object.entries(data)
        .filter(([key]) => !RESERVED.has(key))
        .map(([key, value]) => ({ key, value })),
    [data],
  )

  const filters = Object.entries(data.filters ?? {})
  const summary = Object.entries(data.summary ?? {})

  return (
    <Card className="overflow-hidden border-line/70 bg-surface/70 backdrop-blur-xl">
      <header className="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
        <div className="min-w-0">
          <p className="truncate text-sm text-charcoal">{title}</p>
          <p className="mt-0.5 text-xs text-greige">
            Generated {formatDateTime(data.generated_at)}
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2">{actions}</div>
      </header>

      <div className="px-5 py-5">
          {/* ------------------------------------------ filters */}
          {filters.length > 0 && (
            <div className="mb-5 flex flex-wrap gap-x-6 gap-y-2 rounded-lg border border-line bg-sand-50/70 px-4 py-3">
              {filters.map(([key, value]) => (
                <div key={key} className="min-w-0">
                  <p className="text-[10px] font-medium tracking-[0.14em] text-greige uppercase">
                    {label(key)}
                  </p>
                  <p className="mt-0.5 text-sm text-charcoal">
                    {value === null || value === '' ? 'All' : display(key, value)}
                  </p>
                </div>
              ))}
            </div>
          )}

          {/* ------------------------------------------ summary */}
          {summary.length > 0 && (
            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              {summary.map(([key, value]) => (
                <div
                  key={key}
                  className="rounded-lg border border-line bg-surface px-4 py-3.5"
                >
                  <p className="text-[10px] font-medium tracking-[0.14em] text-muted uppercase">
                    {label(key)}
                  </p>
                  <p className="mt-1 font-display text-2xl text-charcoal tabular-nums">
                    {display(key, value)}
                  </p>
                </div>
              ))}
            </div>
          )}

          {/* ------------------------------------------ sections */}
        {sections.map(({ key, value }) => (
          <Section key={key} name={key} value={value} />
        ))}
      </div>
    </Card>
  )
}

/* ------------------------------------------------------------------ */

function Section({ name, value }: { name: string; value: unknown }) {
  if (Array.isArray(value)) {
    return <TableSection name={name} rows={value as Array<Record<string, unknown>>} />
  }

  if (value && typeof value === 'object') {
    return (
      <section className="mt-6 first:mt-0">
        <Heading>{label(name)}</Heading>

        <dl className="mt-2.5 grid gap-x-6 gap-y-1.5 rounded-lg border border-line bg-surface px-4 py-3.5 text-xs sm:grid-cols-2">
          {Object.entries(value as Record<string, unknown>).map(([key, item]) => (
            <div key={key} className="flex items-baseline justify-between gap-3">
              <dt className="text-muted">{label(key)}</dt>
              <dd className="text-right text-charcoal tabular-nums">{display(key, item)}</dd>
            </div>
          ))}
        </dl>
      </section>
    )
  }

  /* قيمة مفردة — نادرة، بس ما منسقّطها بصمت */
  return (
    <section className="mt-6 first:mt-0">
      <Heading>{label(name)}</Heading>
      <p className="mt-2 text-sm text-charcoal">{display(name, value)}</p>
    </section>
  )
}

function TableSection({ name, rows }: { name: string; rows: Array<Record<string, unknown>> }) {
  const columns = rows.length > 0 ? Object.keys(rows[0]) : []

  return (
    <section className="mt-6 first:mt-0">
      <div className="mb-2.5 flex items-baseline justify-between gap-3">
        <Heading>{label(name)}</Heading>
        <span className="text-xs text-greige tabular-nums">{rows.length.toLocaleString()}</span>
      </div>

      {rows.length === 0 ? (
        <p className="rounded-lg border border-line bg-sand-50 px-3.5 py-3 text-xs text-greige">
          Nothing in this period.
        </p>
      ) : (
        <div className="overflow-x-auto rounded-lg border border-line">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-line bg-sand-50 text-[10px] font-medium tracking-wide text-muted uppercase">
                {columns.map((column) => (
                  <th key={column} className="px-3.5 py-2 font-medium whitespace-nowrap">
                    {label(column)}
                  </th>
                ))}
              </tr>
            </thead>

            <tbody className="divide-y divide-line bg-surface">
              {rows.map((row, index) => (
                <tr key={index}>
                  {columns.map((column) => (
                    <td
                      key={column}
                      className={`px-3.5 py-2 align-top ${
                        MONEY_KEY.test(column) || typeof row[column] === 'number'
                          ? 'text-right tabular-nums'
                          : ''
                      }`}
                    >
                      {display(column, row[column])}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </section>
  )
}

function Heading({ children }: { children: ReactNode }) {
  return (
    <h3 className="text-[11px] font-medium tracking-[0.18em] text-muted uppercase">{children}</h3>
  )
}

/* ------------------------------------------------------------------ */

/** "revenue_by_plan" → "Revenue by plan" */
function label(key: string): string {
  const words = key.replace(/[_-]+/g, ' ').trim()
  return words.charAt(0).toUpperCase() + words.slice(1)
}

function display(key: string, value: unknown): string {
  if (value === null || value === undefined || value === '') return '—'

  if (typeof value === 'boolean') return value ? 'Yes' : 'No'

  if (typeof value === 'number') {
    return MONEY_KEY.test(key) ? money(value) : value.toLocaleString()
  }

  if (typeof value === 'string') {
    if (ISO_DATE.test(value)) return formatDateTime(value)

    /* حقول التاريخ في filters بتيجي YYYY-MM-DD بلا وقت */
    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) return formatDate(value)

    /*
      الأعمدة العشرية بترجع نصوص من Eloquent (decimal casts). لو
      المفتاح نقدي والنص رقم، منسّقه كمبلغ — وإلا بيطلع "165.00" خام
      جنب "495.00 JOD" في نفس الجدول.
    */
    if (MONEY_KEY.test(key) && value !== '' && !Number.isNaN(Number(value))) {
      return money(value)
    }

    return value.replace(/_/g, ' ')
  }

  return JSON.stringify(value)
}
