import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { AdminLimitRequest, LimitRequestFilters } from './types'

/*
| api/admin/limit-requests
|   GET   /                 quotes.view
|   GET   /{id}             quotes.view
|   PATCH /{id}/quote       quotes.update   { price, valid_days, admin_note }
|   PATCH /{id}/reject      quotes.reject   { reason }
*/

export type LimitRequestPage = Paginated<AdminLimitRequest> & { counts: Record<string, number> }

export async function listLimitRequests(filters: LimitRequestFilters): Promise<LimitRequestPage> {
  const { data } = await api.get('/admin/limit-requests', { params: filters })
  return { ...unwrapPage<AdminLimitRequest>(data), counts: data?.meta?.counts ?? {} }
}

export async function showLimitRequest(id: number): Promise<AdminLimitRequest> {
  const { data } = await api.get(`/admin/limit-requests/${id}`)
  return unwrap<AdminLimitRequest>(data)
}

export async function quoteLimitRequest(
  id: number,
  input: { price: number; valid_days: number; admin_note?: string },
): Promise<AdminLimitRequest> {
  const { data } = await api.patch(`/admin/limit-requests/${id}/quote`, input)
  return unwrap<AdminLimitRequest>(data)
}

export async function rejectLimitRequest(id: number, reason: string): Promise<AdminLimitRequest> {
  const { data } = await api.patch(`/admin/limit-requests/${id}/reject`, { reason })
  return unwrap<AdminLimitRequest>(data)
}
