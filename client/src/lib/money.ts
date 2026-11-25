/*
|--------------------------------------------------------------------------
| Money formatting
|--------------------------------------------------------------------------
|
| موضوعة في lib لأن أكثر من شاشة بتستعملها (الخطط، عروض الأسعار).
| كانت مكرّرة في features/plans/pricing.ts و features/dashboard/charts.tsx
| بثلاث نسخ متشابهة — نسخة واحدة أسهل لما تتغيّر العملة.
|
| القيم بترجع من الباك إند كنصوص (Eloquent decimal casts)، فالدوال
| بتقبل نص أو رقم.
|
*/

export const CURRENCY_CODE = 'JOD'

/** رقم بلا وحدة — للأماكن اللي بتحط العملة جنبه بحجم أصغر. */
export function amount(value: string | number | null | undefined): string {
  const n = typeof value === 'string' ? Number(value) : (value ?? 0)
  if (!Number.isFinite(n)) return '0.00'

  return n.toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

/** رقم مع العملة. */
export function money(value: string | number | null | undefined): string {
  return `${amount(value)} ${CURRENCY_CODE}`
}
