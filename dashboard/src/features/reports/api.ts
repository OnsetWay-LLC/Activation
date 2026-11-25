import axios from 'axios'
import { api } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Reports
|--------------------------------------------------------------------------
|
| نقاط التقارير بترجّع PDF مش JSON، فمنطلبها كـblob.
|
| الجانب المزعج في responseType: 'blob' إنه بينطبق على استجابات
| الخطأ كمان — 422 بترجع Blob فيه JSON بدل كائن، و errorMessage()
| بتشوف Blob وما بتلاقي رسالة. inflateBlobError تحت بتفكّه وبترجّع
| الخطأ لشكله الطبيعي قبل ما يوصل للواجهة.
|
*/

export type ReportFile = {
  blob: Blob
  fileName: string
}

export type ReportParams = Record<string, string | number | undefined>

export async function generateReport(
  path: string,
  params: ReportParams,
): Promise<ReportFile> {
  try {
    const response = await api.get(path, {
      params,
      responseType: 'blob',
    })

    return {
      /*
        السيرفر بيرجّع Content-Type صحيح، بس منعيد لفّه بنوع صريح:
        بعض المتصفحات بتفتح blob بلا نوع كتنزيل بدل ما تعرضه.
      */
      blob: new Blob([response.data], { type: 'application/pdf' }),
      fileName: fileNameFrom(response.headers['content-disposition']) ?? fallbackName(path, params),
    }
  } catch (error) {
    throw await inflateBlobError(error)
  }
}

/* ------------------------------------------------------------------ */

/*
| الاسم جاي من الهيدر اللي بيبنيه الكنترولر. Content-Disposition
| مكشوف عبر exposed_headers في config/cors.php — بدونه المتصفح
| بيخفيه عن الجافاسكربت حتى لو السيرفر بعته.
*/
function fileNameFrom(header: unknown): string | null {
  if (typeof header !== 'string') return null

  const match = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(header)
  if (!match) return null

  try {
    return decodeURIComponent(match[1])
  } catch {
    return match[1]
  }
}

function fallbackName(path: string, params: ReportParams): string {
  const key = path.split('/').pop() ?? 'report'
  return `${key}-report-${params.from_date}-to-${params.to_date}.pdf`
}

/** يحوّل جسم خطأ من Blob لكائن، فـ errorMessage() بتشتغل عليه عادي. */
async function inflateBlobError(error: unknown): Promise<unknown> {
  if (!axios.isAxiosError(error)) return error

  const data = error.response?.data
  if (!(data instanceof Blob)) return error

  try {
    const text = await data.text()
    error.response!.data = JSON.parse(text)
  } catch {
    /* مش JSON — منتركه كما هو و errorMessage بترجع رسالة عامة */
  }

  return error
}

/*
|--------------------------------------------------------------------------
| JSON
|--------------------------------------------------------------------------
|
| نفس النقطة مع format=json بترجّع المصفوفة اللي بتتغذّى عليها قوالب
| الـPDF، بلا أي تحويل. يعني الشاشة والملف بيقرأوا نفس المصدر — ما في
| احتمال يختلفوا.
|
| الشكل بيفرق بين تقرير وتقرير، وكلها بتشترك في filters و summary و
| generated_at، والباقي مصفوفات (جداول) أو كائنات (بطاقات). الشاشة
| بتقرأها كقاموس عام بدل نوع لكل تقرير.
*/

export type ReportData = {
  filters: Record<string, unknown>
  summary: Record<string, unknown>
  generated_at: string
} & Record<string, unknown>

export async function fetchReportData(
  path: string,
  params: ReportParams,
): Promise<ReportData> {
  try {
    const { data } = await api.get(path, { params: { ...params, format: 'json' } })
    return (data as { data: ReportData }).data
  } catch (error) {
    throw await inflateBlobError(error)
  }
}
