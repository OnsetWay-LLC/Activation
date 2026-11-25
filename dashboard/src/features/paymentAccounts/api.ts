import { api, unwrap } from '@/lib/api'

/*
| حساباتنا نحن — وين يحوّل العميل. مش حسابات العملاء.
|
| routes/project_admin.php تحت api/admin/payment-accounts.
| index بيرجّع Resource::collection بلا ترقيم (العدد صغير بطبيعته)،
| وباقي النقاط بترجع { success, data }.
|
| العميل بيقرأ نفس البيانات من /api/salon/payment-accounts — نسخة
| أضيق، بلا حقول التدقيق.
*/

export const PAYMENT_METHODS = ['bank_transfer', 'cliq', 'cash'] as const

export type PaymentMethod = (typeof PAYMENT_METHODS)[number]

export const METHOD_LABEL: Record<PaymentMethod, string> = {
  bank_transfer: 'Bank transfer',
  cliq: 'CliQ',
  cash: 'Cash',
}

export type PaymentAccount = {
  id: number
  method: PaymentMethod

  label: string | null
  bank_name: string | null
  account_name: string | null

  iban: string | null
  account_number: string | null
  swift: string | null

  cliq_alias: string | null
  instructions: string | null

  is_active: boolean
  sort_order: number

  created_by: number | null
  updated_by: number | null

  created_at: string | null
  updated_at: string | null
  deleted_at: string | null
}

/*
| الحمولة كاملة دايماً حتى في PATCH: الباك إند بيقبل جزئي، بس إرسال
| النموذج كامل بيتجنّب "حقل انمسح لأنه ما انبعت".
|
| الحقول اللي ما إلها معنى للطريقة بينظّفها السيرفر (scrub في
| PaymentAccountService) — فما منهتم نفرّغها هون.
*/
export type PaymentAccountPayload = {
  method: PaymentMethod
  label: string | null
  bank_name: string | null
  account_name: string | null
  iban: string | null
  account_number: string | null
  swift: string | null
  cliq_alias: string | null
  instructions: string | null
  is_active: boolean
  sort_order: number
}

export async function listPaymentAccounts(): Promise<PaymentAccount[]> {
  const { data } = await api.get('/admin/payment-accounts')
  return unwrap<PaymentAccount[]>(data) ?? []
}

export async function createPaymentAccount(
  payload: PaymentAccountPayload,
): Promise<PaymentAccount> {
  const { data } = await api.post('/admin/payment-accounts', payload)
  return unwrap<PaymentAccount>(data)
}

export async function updatePaymentAccount(
  id: number,
  payload: PaymentAccountPayload,
): Promise<PaymentAccount> {
  const { data } = await api.patch(`/admin/payment-accounts/${id}`, payload)
  return unwrap<PaymentAccount>(data)
}

/** حذف ناعم — الحساب بيختفي عن العميل ويضل مقروءاً في الدفعات القديمة. */
export async function deletePaymentAccount(id: number): Promise<void> {
  await api.delete(`/admin/payment-accounts/${id}`)
}
