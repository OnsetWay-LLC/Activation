import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { Payment, PaymentFilters, VerifyPayload } from './types'

/*
| api/admin/payments.
|
| index بترجّع Resource::collection → { data, links, meta }.
| show / verify / reject بترجّعوا { success, message?, data }.
*/

export async function listPayments(filters: PaymentFilters): Promise<Paginated<Payment>> {
  const { data } = await api.get('/admin/payments', { params: filters })
  return unwrapPage<Payment>(data)
}

export async function showPayment(id: number): Promise<Payment> {
  const { data } = await api.get(`/admin/payments/${id}`)
  return unwrap<Payment>(data)
}

/*
| تأكيد الدفعة ليس تغيير حالة فقط. PaymentService::verify بتعمل
| داخل معاملة واحدة:
|
|   payment → paid · order → paid
|   إنشاء اشتراك + توليد رابط تفعيل
|   إنشاء فاتورة وإيصال
|   إرسال إيميلين للعميل (فاتورة + إيصال)
|
| ولهيك النافذة بتقول هذا صراحة قبل الضغط — ما في تراجع.
*/
export async function verifyPayment(id: number, payload: VerifyPayload): Promise<Payment> {
  const { data } = await api.patch(`/admin/payments/${id}/verify`, payload)
  return unwrap<Payment>(data)
}

/** بتكتب payment_status = 'failed' مع السبب — مش 'rejected'. */
export async function rejectPayment(id: number, reason: string): Promise<Payment> {
  const { data } = await api.patch(`/admin/payments/${id}/reject`, { reason })
  return unwrap<Payment>(data)
}
