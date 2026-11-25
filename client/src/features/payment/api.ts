import axios from 'axios'
import { api, unwrap } from '@/lib/api'
import type { Order } from '@/features/plans/api'

/*
|--------------------------------------------------------------------------
| Payment
|--------------------------------------------------------------------------
|
| POST /api/client/orders/{orderId}/payments   محمي بـ client-api
|
| هاد **تسجيل** لدفعة صارت برّا النظام، مش بوابة دفع: العميل بيحوّل
| أو بيدفع كليك أو نقداً، وبيسجّل هون كيف دفع مع مرجع وإثبات،
| والأدمن بيتحقّق ويفعّل. حتى visa: التكامل مع البوابة لسا ما انعمل
| (gateway_transaction_id بيتكتب null دايماً في PaymentService).
|
| فما في أي حقل بطاقة هون، ولا لازم يكون.
|
| المبلغ **مش** منّا: السيرفر بياخده من order.final_price. أي قيمة
| نبعتها بتتجاهل — وهاد صح، لأن العميل ما بيحدد كم يدفع.
|
*/

/*
| الطرق المعروضة = الطرق اللي يقدر الأدمن يتحقق منها فعلاً.
|
| MANUAL_METHODS في ProjectAdminServicesPaymentPaymentService هي
| ['cash', 'bank_transfer', 'cliq'] بالضبط، و verify() بترمي 409
| "This payment method cannot be verified manually" لأي طريقة برّاها.
|
| visa مستثناة عن قصد في الباك إند: محجوزة للبوابة، والبوابة لسا ما
| انبنت (ما في webhook ولا callback، و gateway_transaction_id
| بينكتب null دايماً). فعرضها هون كان بينشئ دفعة عالقة في pending
| للأبد — لا الأدمن بيقدر يوثّقها ولا في بوابة بتأكّدها، والصالون
| ما بينفعّل.
|
| لما تنبني البوابة: visa بترجع هون، بس مسارها مختلف كلياً — إعادة
| توجيه للبوابة ثم callback بيكتب gateway_transaction_id و paid_at،
| بلا ما يمرّ على هذا النموذج أصلاً.
*/
export const PAYMENT_METHODS = ['bank_transfer', 'cliq', 'cash'] as const

export type PaymentMethod = (typeof PAYMENT_METHODS)[number]

/*
| مرآة لقواعد CreatePaymentRequest:
|   payment_proof  mimes:jpg,jpeg,png,pdf  max:5120 (كيلوبايت)
*/
export const PROOF_MAX_BYTES = 5120 * 1024
export const PROOF_TYPES = ['image/jpeg', 'image/png', 'application/pdf']
export const PROOF_ACCEPT = '.jpg,.jpeg,.png,.pdf'

export type PaymentInput = {
  method: PaymentMethod
  reference: string
  notes: string
  proof: File | null
}

export type Payment = {
  id: number
  order_id: number
  payment_method: PaymentMethod
  payment_status: string
  amount: string
  transaction_reference: string | null
  payment_proof: string | null
  paid_at: string | null
  verified_at: string | null
  created_at: string | null
}

export async function createPayment(
  orderId: number,
  input: PaymentInput,
): Promise<Payment> {
  /*
    FormData مش JSON: في ملف مرفق، و Laravel بيقرأ الملفات من
    multipart فقط. axios بيحط Content-Type مع الـboundary لحاله —
    تحديده يدوياً بيكسر التحليل لأن الـboundary بيضيع.
  */
  const body = new FormData()
  body.append('payment_method', input.method)

  if (input.reference.trim()) body.append('transaction_reference', input.reference.trim())
  if (input.notes.trim()) body.append('notes', input.notes.trim())
  if (input.proof) body.append('payment_proof', input.proof)

  const { data } = await api.post(`/client/orders/${orderId}/payments`, body)

  return unwrap<Payment>(data)
}

/** مفتاح الترجمة المناسب لفشل الدفع. */
export function paymentErrorKey(error: unknown): string {
  if (!axios.isAxiosError(error)) return 'payment.errors.generic'

  /*
    409 من PaymentService: الطلب مدفوع أصلاً، أو مش في حالة
    pending_payment، أو عنده دفعة ناجحة. الثلاثة بيعنوا نفس الإشي
    للعميل — ما في إشي يدفعه هون.
  */
  if (error.response?.status === 409) return 'payment.errors.conflict'

  return 'payment.errors.generic'
}

/* ------------------------------------------------------------------ */

/*
| ما في GET /client/orders/{id} في الباك إند — الطلب بينعرف مرة وحدة
| في رد POST /orders وبس. فمنحفظ ملخّصه في sessionStorage عشان شاشة
| الدفع تقدر تعرضه بعد التنقّل أو إعادة التحميل.
|
| sessionStorage مش localStorage: ملخّص طلب قيد الدفع ما إله معنى
| بعد إغلاق التبويب.
|
| ولو ضاع، الشاشة بتضل تشتغل: المبلغ بيتحدّد على السيرفر أصلاً،
| فالملخّص للعرض بس.
*/

const ORDER_KEY = (id: number) => `onsetway.client.order.${id}`

export function rememberOrder(order: Order): void {
  try {
    sessionStorage.setItem(ORDER_KEY(order.id), JSON.stringify(order))
  } catch {
    /* التخزين محجوب — شاشة الدفع بتشتغل بلا ملخّص */
  }
}

export function recallOrder(id: number): Order | null {
  try {
    const raw = sessionStorage.getItem(ORDER_KEY(id))
    return raw ? (JSON.parse(raw) as Order) : null
  } catch {
    return null
  }
}

export function forgetOrder(id: number): void {
  try {
    sessionStorage.removeItem(ORDER_KEY(id))
  } catch {
    /* لا شيء نفعله */
  }
}

/* ------------------------------------------------------------------ */

/*
| حساباتنا نحن — وين يحوّل العميل. الأدمن بيدخلها من لوحة التحكم
| (‎/api/admin/payment-accounts) والعميل بيقرأها فقط.
|
| محمية بـ client-api مش عامة زي الخطط: تفاصيل حساب بنكي ما بتنكشف
| لزائر مجهول.
|
| الحقول الفاضية بتنشال من الرد تماماً (شوف Salon PaymentAccountResource)،
| فكلها اختيارية هون — وجود المفتاح يعني إن له قيمة.
*/
export type PaymentAccount = {
  id: number
  method: PaymentMethod
  label?: string
  bank_name?: string
  account_name?: string
  iban?: string
  account_number?: string
  swift?: string
  cliq_alias?: string
  instructions?: string
}

export async function fetchPaymentAccounts(): Promise<PaymentAccount[]> {
  const { data } = await api.get('/client/payment-accounts')
  return unwrap<PaymentAccount[]>(data) ?? []
}
