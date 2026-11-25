import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { Registration, RegistrationFilters, UpdateRegistrationPayload } from './types'

/*
| api/admin/registrations.
|
| index بيرجّع Resource::collection بلا additional، يعني { data, links,
| meta } نضيفة. show و update بيرجّعوا Resource مفردة → { data }.
| destroy بيرجّع { success, message }.
*/

export async function listRegistrations(
  filters: RegistrationFilters,
): Promise<Paginated<Registration>> {
  const { data } = await api.get('/admin/registrations', { params: filters })
  return unwrapPage<Registration>(data)
}

export async function showRegistration(id: number): Promise<Registration> {
  const { data } = await api.get(`/admin/registrations/${id}`)
  return unwrap<Registration>(data)
}

export async function updateRegistration(
  id: number,
  payload: UpdateRegistrationPayload,
): Promise<Registration> {
  const { data } = await api.patch(`/admin/registrations/${id}`, payload)
  return unwrap<Registration>(data)
}

/*
| حذف ناعم — الموديل عليه SoftDeletes. الصف بيختفي من القائمة بس
| بيضل في الجدول، وما في نقطة استرجاع في الباك إند لهاد المورد.
*/
export async function deleteRegistration(id: number): Promise<void> {
  await api.delete(`/admin/registrations/${id}`)
}
