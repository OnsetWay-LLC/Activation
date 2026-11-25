import { useEffect, useMemo, useRef, useState } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import { NavLink, useParams } from 'react-router-dom'
import { Button, Card, Input } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { listPlans } from '@/features/plans/api'
import {
  fetchReportData,
  generateReport,
  type ReportData,
  type ReportFile,
  type ReportParams,
} from './api'
import { ReportView } from './ReportView'
import { findReport, REPORTS, type FilterField, type ReportDef } from './registry'

/*
|--------------------------------------------------------------------------
| Reports
|--------------------------------------------------------------------------
|
| شاشة واحدة لكل التقارير الستة — الفلاتر بتتبنى من registry.ts حسب
| التقرير المختار. المسار /reports/:report عشان كل تقرير يكون رابط
| قابل للمشاركة والرجوع له.
|
| كل نقطة بترجّع PDF بـ Content-Disposition: attachment، يعني فتحها
| برابط عادي بتنزّل الملف على طول. وما بينفع رابط عادي أصلاً —
| النقاط محميّة بـJWT في هيدر Authorization، والمتصفح ما بيبعته مع
| <a href> ولا مع <iframe src>.
|
| الحل: منجيب الملف كـblob بالطلب العادي (مع الهيدر)، ومنعمل منه
| object URL. الـblob URL محلّي للصفحة، فالـiframe بيعرضه بلا
| مصادقة وبلا ما يهمّه Content-Disposition تبع السيرفر. نفس الطلب
| بيخدم المعاينة والتنزيل والفتح في تبويب جديد.
|
*/

function toInput(date: Date): string {
  /* التقويم المحلي مش ISO/UTC — وإلا "اليوم" بينزاح يوم على الحواف */
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

function startOfYear(): string {
  return toInput(new Date(new Date().getFullYear(), 0, 1))
}

function startOfMonth(): string {
  const now = new Date()
  return toInput(new Date(now.getFullYear(), now.getMonth(), 1))
}

function daysAgo(days: number): string {
  const date = new Date()
  date.setDate(date.getDate() - days)
  return toInput(date)
}

function defaults(report: ReportDef): Record<string, string> {
  const values: Record<string, string> = {
    from_date: startOfYear(),
    to_date: toInput(new Date()),
  }

  /* group_by مطلوب عملياً — الخدمة بتفترض 'month' لو ما انبعت */
  if (report.fields.some((f) => f.name === 'group_by')) values.group_by = 'month'

  return values
}

/* ------------------------------------------------------------------ */

export default function ReportsPage() {
  const { report: reportKey } = useParams()
  const report = findReport(reportKey)

  const [values, setValues] = useState<Record<string, string>>(() => defaults(report))

  /*
  | البيانات هي النتيجة الأساسية، والـPDF بينجلب عند الطلب فقط.
  | كان العكس: كل توليد بيبني ملف نص ميغابايت حتى لو الأدمن بدو
  | يشوف رقم واحد.
  */
  const [data, setData] = useState<ReportData | null>(null)
  const [file, setFile] = useState<ReportFile | null>(null)
  const [objectUrl, setObjectUrl] = useState<string | null>(null)
  const [error, setError] = useState<string | null>(null)

  /*
  | object URLs بتضل محجوزة في الذاكرة لحد ما تنلغى صراحة. منحتفظ
  | بالأخير في ref عشان نلغيه وقت الاستبدال أو الخروج من الشاشة.
  */
  const urlRef = useRef<string | null>(null)

  function clearPreview() {
    if (urlRef.current) URL.revokeObjectURL(urlRef.current)
    urlRef.current = null

    setFile(null)
    setObjectUrl(null)
  }

  function clearAll() {
    clearPreview()
    setData(null)
  }

  /* تبديل التقرير بيصفّر الفلاتر والمعاينة — فلاتر تقرير ما بتنطبق على غيره */
  useEffect(() => {
    setValues(defaults(report))
    setError(null)
    clearAll()
  }, [report.key])

  useEffect(() => {
    return () => {
      if (urlRef.current) URL.revokeObjectURL(urlRef.current)
    }
  }, [])

  /* قائمة الخطط لأي تقرير فيه فلتر خطة */
  const needsPlans = report.fields.some((field) => field.kind === 'plan')

  const plansQuery = useQuery({
    queryKey: ['plans', 1],
    queryFn: () => listPlans(1),
    enabled: needsPlans,
    staleTime: 5 * 60_000,
  })

  function currentParams(): ReportParams {
    const params: ReportParams = {}

    for (const [key, value] of Object.entries(values)) {
      if (value !== '') params[key] = value
    }

    return params
  }

  /* التوليد بيجيب البيانات — الملف لأ */
  const generate = useMutation({
    mutationFn: () => fetchReportData(report.path, currentParams()),
    onSuccess: (result) => {
      /* الفلاتر تغيّرت، فأي PDF متحضّر من قبل صار لأرقام تانية */
      clearPreview()
      setData(result)
    },
    onError: (err) => {
      setError(errorMessage(err))
      clearAll()
    },
  })

  /*
  | الـPDF بينجلب عند أول ضغطة على فتح أو تنزيل، وبينحفظ للضغطة
  | الثانية — الملف نص ميغابايت وما في داعي نبنيه مرتين.
  */
  const pdf = useMutation({
    mutationFn: async () => {
      if (objectUrl && file) return { url: objectUrl, file }

      const result = await generateReport(report.path, currentParams())

      const url = URL.createObjectURL(result.blob)
      urlRef.current = url

      setFile(result)
      setObjectUrl(url)

      return { url, file: result }
    },
    onError: (err) => setError(errorMessage(err)),
  })

  async function openPdf() {
    setError(null)

    /*
      النافذة بتنفتح قبل الانتظار عن قصد: window.open بعد await
      بيعتبره المتصفح مش ناتج عن ضغطة وبيحجبه كنافذة منبثقة.
    */
    const tab = window.open('', '_blank')
    const result = await pdf.mutateAsync().catch(() => null)

    if (!result) {
      tab?.close()
      return
    }

    if (tab) tab.location.href = result.url
    else window.open(result.url, '_blank')
  }

  async function downloadPdf() {
    setError(null)

    const result = await pdf.mutateAsync().catch(() => null)
    if (!result) return

    const link = document.createElement('a')
    link.href = result.url
    link.download = result.file.fileName
    link.click()
  }

  const invalidRange = useMemo(() => {
    const from = values.from_date ?? ''
    const to = values.to_date ?? ''
    return from !== '' && to !== '' && to < from
  }, [values.from_date, values.to_date])

  function set(name: string, value: string) {
    setValues((current) => ({ ...current, [name]: value }))
  }

  function run() {
    setError(null)

    if (invalidRange) {
      setError('The end date cannot be before the start date.')
      return
    }

    generate.mutate()
  }

  function setRange(from: string) {
    setValues((current) => ({ ...current, from_date: from, to_date: toInput(new Date()) }))
  }

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-5">
        <h1 className="text-3xl text-charcoal">Reports</h1>
        <p className="mt-1 text-sm text-muted">{report.description}</p>
      </header>

      {/* ---------------------------------------------- report picker */}
      <nav className="mb-5 flex flex-wrap gap-1.5">
        {REPORTS.map((item) => (
          <NavLink
            key={item.key}
            to={`/reports/${item.key}`}
            className={({ isActive }) =>
              `rounded-full border px-3.5 py-1.5 text-xs transition-colors ${
                isActive
                  ? 'border-charcoal bg-charcoal text-ivory'
                  : 'border-line bg-surface text-muted hover:bg-sand/50 hover:text-charcoal'
              }`
            }
          >
            {item.title}
          </NavLink>
        ))}
      </nav>

      {/* ---------------------------------------------- filters */}
      <Card className="mb-5 px-6 py-5">
        <div className="grid gap-x-5 gap-y-4 sm:grid-cols-2 lg:grid-cols-4">
          {report.fields.map((field) => (
            <FieldControl
              key={field.name}
              field={field}
              value={values[field.name] ?? ''}
              onChange={(value) => set(field.name, value)}
              plans={plansQuery.data?.items ?? []}
              minDate={field.name === 'to_date' ? values.from_date : undefined}
              maxDate={field.name === 'from_date' ? values.to_date : undefined}
            />
          ))}
        </div>

        <div className="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
          <div className="flex flex-wrap items-center gap-1.5">
            <span className="mr-1 text-xs text-greige">Quick range</span>

            <Preset label="This month" onClick={() => setRange(startOfMonth())} />
            <Preset label="Last 90 days" onClick={() => setRange(daysAgo(90))} />
            <Preset label="This year" onClick={() => setRange(startOfYear())} />
          </div>

          <Button onClick={run} loading={generate.isPending} disabled={invalidRange}>
            {data ? 'Regenerate' : 'Generate report'}
          </Button>
        </div>
      </Card>

      {error && (
        <p
          role="alert"
          className="mb-5 rounded-lg border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger"
        >
          {error}
        </p>
      )}

      {/* ---------------------------------------------- result */}
      {data ? (
        <ReportView
          data={data}
          title={`${report.title} report`}
          actions={
            <>
              <Button variant="secondary" loading={pdf.isPending} onClick={openPdf}>
                Open PDF
              </Button>
              <Button variant="secondary" loading={pdf.isPending} onClick={downloadPdf}>
                Download PDF
              </Button>
            </>
          }
        />
      ) : (
        <Card className="px-6 py-16 text-center">
          <p className="font-display text-lg text-charcoal">
            {generate.isPending ? 'Pulling the numbers…' : 'No report yet'}
          </p>
          <p className="mx-auto mt-1.5 max-w-sm text-sm text-muted">
            {generate.isPending
              ? 'The figures appear here as soon as they are ready.'
              : 'Pick a period and generate — the numbers show here, and the PDF is one click away.'}
          </p>
        </Card>
      )}

    </div>
  )
}

/* ------------------------------------------------------------------ */

const CONTROL =
  'w-full rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal ' +
  'focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none'

function FieldControl({
  field,
  value,
  onChange,
  plans,
  minDate,
  maxDate,
}: {
  field: FilterField
  value: string
  onChange: (value: string) => void
  plans: Array<{ id: number; name: string }>
  minDate?: string
  maxDate?: string
}) {
  const id = `rpt-${field.name}`

  return (
    <div>
      <label htmlFor={id} className="mb-1.5 block text-xs tracking-wide text-muted">
        {field.label}
      </label>

      {field.kind === 'date' && (
        <input
          id={id}
          type="date"
          value={value}
          min={minDate || undefined}
          max={maxDate || undefined}
          onChange={(e) => onChange(e.target.value)}
          className={CONTROL}
        />
      )}

      {field.kind === 'text' && (
        <Input
          id={id}
          value={value}
          onChange={(e) => onChange(e.target.value)}
          maxLength={190}
          placeholder={field.placeholder}
        />
      )}

      {field.kind === 'select' && (
        <select
          id={id}
          value={value}
          onChange={(e) => onChange(e.target.value)}
          className={CONTROL}
        >
          {/*
            group_by وحده بلا خيار "أي" — الخدمة بتفترض 'month' لو
            ما انبعت، فعرض "Any" بيوحي بسلوك مش موجود.
          */}
          {field.name !== 'group_by' && <option value="">Any</option>}

          {field.options.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      )}

      {field.kind === 'plan' && (
        <select
          id={id}
          value={value}
          onChange={(e) => onChange(e.target.value)}
          className={CONTROL}
        >
          <option value="">Any</option>
          {plans.map((plan) => (
            <option key={plan.id} value={plan.id}>
              {plan.name}
            </option>
          ))}
        </select>
      )}

      {field.kind === 'bool' && (
        <select
          id={id}
          value={value}
          onChange={(e) => onChange(e.target.value)}
          className={CONTROL}
        >
          <option value="">Any</option>
          <option value="1">Yes</option>
          <option value="0">No</option>
        </select>
      )}
    </div>
  )
}

function Preset({ label, onClick }: { label: string; onClick: () => void }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className="rounded-full border border-line bg-surface px-3 py-1.5 text-xs text-muted transition-colors hover:bg-sand/50 hover:text-charcoal"
    >
      {label}
    </button>
  )
}
