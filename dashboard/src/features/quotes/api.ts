import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { Quote, QuoteFilters } from './types'

/*
| api/admin/quotes. كل نقطة عندها صلاحية مستقلة في الراوت:
| quotes.view · quotes.update · quotes.approve · quotes.reject · quotes.send
*/

export async function listQuotes(filters: QuoteFilters): Promise<Paginated<Quote>> {
  const { data } = await api.get('/admin/quotes', { params: filters })
  return unwrapPage<Quote>(data)
}

export async function showQuote(id: number): Promise<Quote> {
  const { data } = await api.get(`/admin/quotes/${id}`)
  return unwrap<Quote>(data)
}

/*
| حفظ السعر بلا موافقة — للعروض المعلّقة فقط. مفيد لما المفاوضة
| على أكثر من جولة والأدمن بدو يثبّت الرقم المتفق عليه قبل ما يعتمده.
*/
export async function updateQuotePrice(id: number, finalPrice: number): Promise<Quote> {
  const { data } = await api.patch(`/admin/quotes/${id}`, { final_price: finalPrice })
  return unwrap<Quote>(data)
}

/** اعتماد + إرسال إيميل للعميل في نفس الطلب. */
export async function approveQuote(id: number, finalPrice: number): Promise<Quote> {
  const { data } = await api.patch(`/admin/quotes/${id}/approve`, { final_price: finalPrice })
  return unwrap<Quote>(data)
}

/** الرفض بيصفّر final_price في الباك إند. */
export async function rejectQuote(id: number, reason: string): Promise<Quote> {
  const { data } = await api.patch(`/admin/quotes/${id}/reject`, { rejection_reason: reason })
  return unwrap<Quote>(data)
}

/** إعادة إرسال إيميل عرض معتمَد. بيرفض أي حالة غير approved. */
export async function sendQuote(id: number): Promise<Quote> {
  const { data } = await api.post(`/admin/quotes/${id}/send`)
  return unwrap<Quote>(data)
}
