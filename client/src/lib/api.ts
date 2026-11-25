import axios, { AxiosError, type AxiosInstance } from 'axios'

/*
|--------------------------------------------------------------------------
| API Client
|--------------------------------------------------------------------------
|
| الباك إند بيرجّع شكلين مختلفين للاستجابة (وهاد مقصود إبقاؤه كما هو):
|
|   1) response()->json(['success' => true, 'data' => ...])   ← أغلب النقاط
|   2) Resource::collection(...)  →  { data, links, meta }    ← نقاط القوائم
|
| unwrap() تحت بتتعامل مع الاثنين، فبقية التطبيق ما بتهتم بالفرق.
|
| التوكن بيعيش في الذاكرة + localStorage. ملاحظة أمنية صريحة: localStorage
| مكشوف لأي XSS. المقابل إن الباك إند بيستخدم JWT في هيدر Authorization
| مش كوكيز، فما في خيار HttpOnly أصلاً بدون تغيير الباك إند.
|
*/

const TOKEN_KEY = 'onsetway.client.token'

/*
| خدمة التفعيل بتخدم أكثر من منتج. كل نسخة من موقع العميل بتبيع منتج
| واحد، وكوده بينبعت مع التسجيل وقائمة الخطط.
*/
export const PRODUCT_CODE: string = import.meta.env.VITE_PRODUCT_CODE?.trim() || 'salon'

/*
| "Keep me signed in" بتتحكم بمكان الحفظ، مش بعمر التوكن:
|
|   مفعّلة  → localStorage    بيضل بعد إغلاق المتصفح
|   مطفية   → sessionStorage  بينمسح مع إغلاق التبويب
|
| عمر التوكن نفسه ثابت 60 دقيقة على السيرفر (config/jwt.php) وما
| بنقدر نمدّده من الواجهة. فهاد أصدق سلوك ممكن نعطيه للخانة بدل ما
| تكون زينة ما بتعمل إشي.
*/

export function getToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY) ?? sessionStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setToken(token: string | null, persist = true): void {
  try {
    /* دايماً ننظّف الاثنين عشان ما يضل توكن قديم في المخزن الثاني */
    localStorage.removeItem(TOKEN_KEY)
    sessionStorage.removeItem(TOKEN_KEY)

    if (!token) return

    const store = persist ? localStorage : sessionStorage
    store.setItem(TOKEN_KEY, token)
  } catch {
    /* التخزين محجوب (تصفح خاص) — الجلسة بتشتغل لحد إعادة التحميل */
  }
}

/*
|--------------------------------------------------------------------------
| API Origin
|--------------------------------------------------------------------------
|
| الترتيب: متغير البيئة أولاً، وإلا بنشتقه من عنوان الصفحة نفسها.
|
| الاشتقاق مقصود: لما تفتح اللوحة من جهاز تاني على الشبكة
| (192.168.1.x:5173)، عنوان ثابت زي 127.0.0.1:8000 بيشير لجهاز
| المتصفح نفسه مش للسيرفر. بأخذ نفس الـ hostname اللي انفتحت منه
| الصفحة مع منفذ الباك إند، فبتشتغل على localhost وعلى الشبكة بلا إعداد.
|
| وبدون احتياط، غياب المتغير كان بيخلّي baseURL نسبي ('/api') فالطلب
| يروح لسيرفر Vite ويرجع 404 — وهاد بالضبط اللي صار لما اختلف اسم
| المتغير عن اللي بيقرأه الكود.
*/

/*
| منفذ الباك إند: من public/runtime-config.js لو المثبّت غيّره (مثلاً لأن
| 8000 محجوز أو الراوتر بيفتح نطاق منافذ معيّن)، وإلا 8000.
*/
type RuntimePorts = {
  api?: number | string
  salon?: number | string
  /* موجود لما HTTPS مفعّل على السيرفر (Caddy قدّام الشاشات). */
  https?: { admin?: number | string; client?: number | string; salon?: number | string } | null
}
const runtimePorts: RuntimePorts = (window as unknown as { __SALON_PORTS__?: RuntimePorts }).__SALON_PORTS__ ?? {}
const API_PORT = String(runtimePorts.api ?? '8000')

function resolveApiOrigin(): string {
  const configured = import.meta.env.VITE_API_URL
  if (configured) return configured.replace(/\/+$/, '')

  /*
  | HTTPS (السيرفر العام): Caddy بيوجّه /api و /storage للباك إند على نفس
  | العنوان، فالطلب بيضل https ونفس الأصل — بدون منفذ 8000 ولا mixed content.
  */
  if (window.location.protocol === 'https:' && runtimePorts.https) return window.location.origin

  return `${window.location.protocol}//${window.location.hostname}:${API_PORT}`
}

export const API_ORIGIN = resolveApiOrigin()

export const api: AxiosInstance = axios.create({
  baseURL: `${API_ORIGIN}/api`,
  headers: { Accept: 'application/json' },
})

api.interceptors.request.use((config) => {
  /*
    نداء حاطط هيدره بنفسه بيضل كما هو.
    
    الدهس الأعمى كان بيكسر أي نداء بحارس تاني: شاشة "ادخل صالوني"
    بتنادي /client/tenant/auth/me بتوكن **المستأجر**، والمُعترِض كان
    بيستبدله بتوكن العميل — و tenant-api بيرفضه بـ401.
  */
  if (config.headers.Authorization) return config

  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

/*
| التوكن عمره 60 دقيقة. عند 401 منجرّب refresh مرة وحدة ومنعيد الطلب.
| isRefreshing بيمنع عاصفة طلبات refresh لما تفشل عدة نداءات متوازية
| بنفس اللحظة — كلهم بينتظروا نفس الوعد.
*/

/*
| نقاط ما بينفع نجدّد التوكن لأجلها:
|
|   login و register   الـ401 منهم يعني بيانات غلط، مش جلسة منتهية.
|                      بلا هالاستثناء كل محاولة دخول فاشلة بتطلق
|                      طلب refresh بتوكن فاضي وبتبعث auth:expired
|                      لمستخدم أصلاً مش مسجّل دخول.
|
|   refresh نفسه       وإلا بندخل بحلقة لا نهائية.
*/
const NO_REFRESH = ['/client/login', '/client/register', '/client/auth/refresh']

let refreshing: Promise<string | null> | null = null

async function refreshToken(): Promise<string | null> {
  try {
    const { data } = await axios.post(
      `${API_ORIGIN}/api/client/auth/refresh`,
      {},
      {
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${getToken() ?? ''}`,
        },
      },
    )
    const next = data?.data?.access_token ?? data?.access_token ?? null
    setToken(next)
    return next
  } catch {
    setToken(null)
    return null
  }
}

api.interceptors.response.use(
  (response) => response,
  async (error: AxiosError) => {
    const original = error.config as (typeof error.config & { _retried?: boolean }) | undefined

    const path = original?.url ?? ''

    /*
      getToken() بالشرط عن قصد: زائر ما عنده توكن أصلاً ما في إشي
      يتجدّد له، والمحاولة بتضيف طلب فاشل على كل 401 عام.
    */
    if (
      error.response?.status !== 401 ||
      !original ||
      original._retried ||
      !getToken() ||
      NO_REFRESH.some((candidate) => path.includes(candidate))
    ) {
      return Promise.reject(error)
    }

    original._retried = true

    refreshing ??= refreshToken().finally(() => {
      refreshing = null
    })

    const token = await refreshing

    if (!token) {
      window.dispatchEvent(new CustomEvent('auth:expired'))
      return Promise.reject(error)
    }

    original.headers = original.headers ?? {}
    original.headers.Authorization = `Bearer ${token}`
    return api.request(original)
  },
)

/* ------------------------------------------------------------------ */

export type Paginated<T> = {
  items: T[]
  total: number
  currentPage: number
  lastPage: number
  perPage: number
}

type Envelope<T> = { success?: boolean; message?: string; data?: T }
type LaravelPage<T> = {
  data: T[]
  meta?: { total: number; current_page: number; last_page: number; per_page: number }
}

/** يفكّ الشكلين: {success,data} أو data مباشرة. */
export function unwrap<T>(payload: Envelope<T> | T): T {
  if (payload && typeof payload === 'object' && 'data' in (payload as Envelope<T>)) {
    return (payload as Envelope<T>).data as T
  }
  return payload as T
}

/** يوحّد استجابة القوائم المرقّمة. */
export function unwrapPage<T>(payload: LaravelPage<T>): Paginated<T> {
  const meta = payload.meta
  return {
    items: payload.data ?? [],
    total: meta?.total ?? payload.data?.length ?? 0,
    currentPage: meta?.current_page ?? 1,
    lastPage: meta?.last_page ?? 1,
    perPage: meta?.per_page ?? 15,
  }
}

/** يستخرج رسالة خطأ صالحة للعرض من أي شكل بيرجّعه الباك إند. */
export function errorMessage(error: unknown): string {
  if (!axios.isAxiosError(error)) return 'Something went wrong.'

  const data = error.response?.data as
    | { message?: string; errors?: Record<string, string[]> }
    | undefined

  const firstFieldError = data?.errors ? Object.values(data.errors)[0]?.[0] : undefined

  return firstFieldError ?? data?.message ?? error.message ?? 'Something went wrong.'
}
