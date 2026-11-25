/*
|--------------------------------------------------------------------------
| Date helpers
|--------------------------------------------------------------------------
|
| الباك إند بيرجّع ISO 8601 بتوقيت السيرفر. new Date() بيحوّلها لتوقيت
| المتصفح تلقائياً، وهاد المطلوب — الأدمن بدو يشوف وقته هو.
|
*/

export function formatDate(value: string | null | undefined): string {
  const date = toDate(value)
  if (!date) return '—'

  return date.toLocaleDateString(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

export function formatDateTime(value: string | null | undefined): string {
  const date = toDate(value)
  if (!date) return '—'

  return date.toLocaleString(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

/*
| "منذ ٣ أيام" بدل "12 Mar 2026".
|
| للقوائم اللي بتتقرأ بالمسح السريع، المسافة الزمنية أسهل من التاريخ
| المطلق — بس هي أقل دقة، فالتاريخ الكامل بيضل متاح في title عند
| الوقوف بالفأرة.
|
| Intl.RelativeTimeFormat مدعومة في كل المتصفحات الحديثة وبتحترم
| لغة المتصفح بلا ما نحمل مكتبة.
*/
const UNITS: Array<[Intl.RelativeTimeFormatUnit, number]> = [
  ['year', 365 * 24 * 60 * 60 * 1000],
  ['month', 30 * 24 * 60 * 60 * 1000],
  ['week', 7 * 24 * 60 * 60 * 1000],
  ['day', 24 * 60 * 60 * 1000],
  ['hour', 60 * 60 * 1000],
  ['minute', 60 * 1000],
]

export function relativeTime(value: string | null | undefined): string {
  const date = toDate(value)
  if (!date) return '—'

  const diff = date.getTime() - Date.now()
  const absolute = Math.abs(diff)

  if (absolute < 60_000) return 'just now'

  const formatter = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' })

  for (const [unit, ms] of UNITS) {
    if (absolute >= ms) {
      return formatter.format(Math.round(diff / ms), unit)
    }
  }

  return 'just now'
}

function toDate(value: string | null | undefined): Date | null {
  if (!value) return null

  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? null : date
}
