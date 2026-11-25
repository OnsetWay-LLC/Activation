import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { Plan, PlanPayload } from './types'

/*
| نقاط الخطط — routes/project_admin.php تحت البادئة api/admin/plans.
|
| index و trashed بيرجّعوا Resource::collection مرقّمة (20 لكل صفحة)،
| وباقي النقاط بترجع مغلّف { success, data }. unwrapPage و unwrap
| بيتكفّلوا بالفرق.
*/

export async function listPlans(page = 1, productId?: number | null): Promise<Paginated<Plan>> {
  const { data } = await api.get('/admin/plans', { params: { page, product_id: productId ?? undefined } })
  return unwrapPage<Plan>(data)
}

export async function listTrashedPlans(page = 1): Promise<Paginated<Plan>> {
  const { data } = await api.get('/admin/plans/trashed', { params: { page } })
  return unwrapPage<Plan>(data)
}

export async function showPlan(id: number): Promise<Plan> {
  const { data } = await api.get(`/admin/plans/${id}`)
  return unwrap<Plan>(data)
}

export async function createPlan(payload: PlanPayload): Promise<Plan> {
  const { data } = await api.post('/admin/plans', payload)
  return unwrap<Plan>(data)
}

export async function updatePlan(id: number, payload: PlanPayload): Promise<Plan> {
  const { data } = await api.patch(`/admin/plans/${id}`, payload)
  return unwrap<Plan>(data)
}

/** حذف ناعم — الخطة بتنتقل للمهملات وبتظل قابلة للاسترجاع. */
export async function deletePlan(id: number): Promise<void> {
  await api.delete(`/admin/plans/${id}`)
}

export async function restorePlan(id: number): Promise<Plan> {
  const { data } = await api.patch(`/admin/plans/${id}/restore`)
  return unwrap<Plan>(data)
}
