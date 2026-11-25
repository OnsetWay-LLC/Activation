import axios from 'axios'
import { api, setToken, unwrap, PRODUCT_CODE } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Salon Auth
|--------------------------------------------------------------------------
|
| نقطتان عامّتان في الباك إند:
|
|   POST /api/client/register   throttle:10,1
|   POST /api/client/login      throttle:5,1
|
| الرسائل اللي بترجع من السيرفر إنجليزية دائماً، والواجهة بتسع لغات.
| فما منعرض نص السيرفر: منترجم رمز الحالة لمفتاح ترجمة، و i18n
| بيطلّع الرسالة بلغة المستخدم.
|
|   401  بيانات غلط          ← login.errors.invalid
|   403  البريد غير مؤكّد     ← login.errors.unverified
|   429  تجاوز حدّ المحاولات  ← *.errors.throttled
|
| استثناء واحد: أخطاء 422 بترجع مربوطة بحقول محدّدة، فبتنعرض تحت
| الحقل نفسه. اللي عنده مفتاح ترجمة بياخده، والباقي بيعرض نص
| السيرفر — رسالة إنجليزية دقيقة أوضح من رسالة عامة مترجمة.
|
*/

export type ClientUser = {
  id: number
  name: string
  business_name: string
  address: string
  email: string
  phone: string
  status: string
  email_verified_at: string | null
}

type LoginPayload = {
  access_token: string
  token_type: string
  expires_in: number
  user: ClientUser
}

export type RegisterInput = {
  name: string
  business_name: string
  address: string
  email: string
  phone: string
  password: string
  password_confirmation: string
}

/* ------------------------------------------------------------------ */

export async function login(
  email: string,
  password: string,
  persist: boolean,
): Promise<ClientUser> {
  const { data } = await api.post('/client/login', { email, password })
  const payload = unwrap<LoginPayload>(data)

  /*
    التوكن بينحفظ قبل ما نرجّع المستخدم: أي طلب بعد الدخول مباشرة
    (زي /auth/me) لازم يلاقي الهيدر جاهز.
  */
  setToken(payload.access_token, persist)

  return payload.user
}

export async function register(input: RegisterInput): Promise<void> {
  await api.post('/client/register', { ...input, product: PRODUCT_CODE })
}

export async function fetchMe(): Promise<ClientUser> {
  const { data } = await api.get('/client/auth/me')
  return unwrap<ClientUser>(data)
}

export async function logout(): Promise<void> {
  try {
    await api.post('/client/auth/logout')
  } catch {
    /*
      التوكن ممكن يكون منتهي أصلاً — الخروج لازم ينجح محلياً بأي حال،
      وإلا المستخدم بيعلق بجلسة ميتة ما بيقدر يطلع منها.
    */
  } finally {
    setToken(null)
  }
}

/* ------------------------------------------------------------------ */

type FieldErrors = Record<string, string[]>

function statusOf(error: unknown): number | undefined {
  return axios.isAxiosError(error) ? error.response?.status : undefined
}

function fieldErrorsOf(error: unknown): FieldErrors {
  if (!axios.isAxiosError(error)) return {}

  const data = error.response?.data as { errors?: FieldErrors } | undefined

  return data?.errors ?? {}
}

/** مفتاح الترجمة المناسب لفشل تسجيل الدخول. */
export function loginErrorKey(error: unknown): string {
  switch (statusOf(error)) {
    case 401:
      return 'login.errors.invalid'
    case 403:
      return 'login.errors.unverified'
    case 429:
      return 'login.errors.throttled'
    default:
      return 'login.errors.generic'
  }
}

export type RegisterFailure = {
  /** رسالة عامة فوق الزر، أو null لو كل الأخطاء مربوطة بحقول. */
  formKey: string | null
  /** رسائل جاهزة للعرض تحت كل حقل — مترجمة أو نص السيرفر. */
  fields: Record<string, string>
  /** الحقول اللي رسالتها مفتاح ترجمة لازم يمرّ على t(). */
  fieldKeys: Record<string, string>
}

/**
 * يفكّ فشل التسجيل لرسالة عامة + رسائل حقول.
 *
 * البريد المكرّر بيرجع 422 على حقل email برسالة
 * "The email has already been taken." — وهاد الخطأ الأكثر شيوعاً
 * في الشاشة، فبياخد ترجمة خاصة بدل نص إنجليزي.
 */
export function registerFailure(error: unknown): RegisterFailure {
  const status = statusOf(error)

  if (status === 429) {
    return { formKey: 'register.errors.throttled', fields: {}, fieldKeys: {} }
  }

  if (status !== 422) {
    return { formKey: 'register.errors.generic', fields: {}, fieldKeys: {} }
  }

  const fields: Record<string, string> = {}
  const fieldKeys: Record<string, string> = {}

  for (const [name, messages] of Object.entries(fieldErrorsOf(error))) {
    const message = messages[0]
    if (!message) continue

    if (name === 'email' && /taken/i.test(message)) {
      fieldKeys[name] = 'register.errors.emailTaken'
      continue
    }

    if (name === 'password' && /confirm/i.test(message)) {
      fieldKeys[name] = 'register.errors.mismatch'
      continue
    }

    fields[name] = message
  }

  const empty = Object.keys(fields).length === 0 && Object.keys(fieldKeys).length === 0

  return {
    formKey: empty ? 'register.errors.generic' : null,
    fields,
    fieldKeys,
  }
}

/* ------------------------------------------------------------------ */

/*
|--------------------------------------------------------------------------
| Password Reset
|--------------------------------------------------------------------------
|
| POST /api/client/forgot-password   عام · throttle 3,1
| POST /api/client/reset-password    عام · throttle 5,1
|
| forgot بترجع 200 دايماً — سواء كان البريد مسجّل أو لا. الباك إند
| مقصود منه هيك: التفريق بيحوّل النقطة لأداة تعدّ من عنده حساب.
| فالواجهة بتعرض "تحقّق من بريدك" في الحالتين، وهاد صح مش تضليل.
*/

export async function requestPasswordReset(email: string): Promise<void> {
  await api.post('/client/forgot-password', { email: email.trim().toLowerCase() })
}

export type ResetPasswordInput = {
  email: string
  token: string
  password: string
  passwordConfirmation: string
}

export async function resetPassword(input: ResetPasswordInput): Promise<void> {
  await api.post('/client/reset-password', {
    email: input.email.trim().toLowerCase(),
    token: input.token,
    password: input.password,
    password_confirmation: input.passwordConfirmation,
  })
}

/** مفتاح الترجمة المناسب لفشل طلب الرابط. */
export function forgotErrorKey(error: unknown): string {
  return statusOf(error) === 429 ? 'forgot.throttled' : 'forgot.generic'
}

/**
 * مفتاح الترجمة المناسب لفشل إعادة التعيين.
 *
 * الباك إند بيرجّع 422 مع الحقل token لما يكون الرابط غير صالح أو
 * منتهٍ أو مستخدم — الثلاثة برسالة واحدة عن قصد، فما منفرّق بينهم هون.
 */
export function resetErrorKey(error: unknown): string {
  const status = statusOf(error)

  if (status === 429) return 'reset.errors.throttled'

  if (status === 422) {
    return fieldErrorsOf(error).token ? 'reset.errors.invalid' : 'reset.errors.generic'
  }

  return 'reset.errors.generic'
}
