import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { ActivationFilters, ActivationRow, GenerateResult } from './types'

export async function listActivations(
  filters: ActivationFilters,
): Promise<Paginated<ActivationRow>> {
  const { data } = await api.get('/admin/activations', { params: filters })
  return unwrapPage<ActivationRow>(data)
}

export async function showActivation(
  subscriptionId: number,
): Promise<{ details: ActivationRow; activation_url: string | null }> {
  const { data } = await api.get(`/admin/activations/${subscriptionId}`)
  return unwrap(data)
}

export async function generateActivation(subscriptionId: number): Promise<GenerateResult> {
  const { data } = await api.post(`/admin/activations/${subscriptionId}/generate`)
  return unwrap(data)
}

export async function sendActivation(subscriptionId: number): Promise<unknown> {
  const { data } = await api.post(`/admin/activations/${subscriptionId}/send`)
  return unwrap(data)
}

/*
| إعادة الإرسال ليست تكرار لـ send.
|
| ActivationService::resend بتولّد توكن جديد أولاً (نفس الصف،
| updateOrCreate) وبعدين بتبعت. يعني الرابط القديم بيبطل. وهاد
| بالضبط اللي بينفع لما الرابط انتهت صلاحيته أو ضاع من العميل —
| send لحاله بترفض الرابط المنتهي بـ409.
|
| فيها تهدئة دقيقة واحدة في الباك إند (429) عشان ما ينقصف بريد
| العميل.
*/
export async function resendActivation(subscriptionId: number): Promise<unknown> {
  const { data } = await api.post(`/admin/activations/${subscriptionId}/resend`)
  return unwrap(data)
}

/*
| إعادة محاولة التجهيز — للاشتراك اللي فشل إنشاء صالونه. بتعيد
| إطلاق ProvisionSalonTenantJob ولا علاقة لها بالإيميل.
|
| الباك إند بيقبلها فقط لما تكون حالة التفعيل 'failed'، وإلا 409.
*/
export async function retryActivation(subscriptionId: number): Promise<unknown> {
  const { data } = await api.post(`/admin/activations/${subscriptionId}/retry`)
  return unwrap(data)
}
