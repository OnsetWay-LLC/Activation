import { api, unwrap } from '@/lib/api'
import type { CreateRolePayload, Permission, Role, UpdateRolePayload } from './types'

export async function listRoles(): Promise<Role[]> {
  const { data } = await api.get('/admin/roles')
  return unwrap<Role[]>(data)
}

/** الوحيدة اللي بترجّع الصلاحيات — index ما بيحمّلها (whenLoaded). */
export async function showRole(id: number): Promise<Role> {
  const { data } = await api.get(`/admin/roles/${id}`)
  return unwrap<Role>(data)
}

export async function createRole(payload: CreateRolePayload): Promise<Role> {
  const { data } = await api.post('/admin/roles', payload)
  return unwrap<Role>(data)
}

export async function updateRole(id: number, payload: UpdateRolePayload): Promise<Role> {
  const { data } = await api.patch(`/admin/roles/${id}`, payload)
  return unwrap<Role>(data)
}

export async function deleteRole(id: number): Promise<void> {
  await api.delete(`/admin/roles/${id}`)
}

/*
| قائمة الصلاحيات المتاحة.
|
| ما في نقطة مخصصة للصلاحيات وحدها — بتيجي ضمن خيارات إنشاء الأدمن.
| وهاي النقطة محصورة بالسوبر أدمن (abort 403 في getCreationOptions)،
| يعني شاشة الأدوار عملياً للسوبر أدمن بس.
|
| مهم: AdminCreationOptionsResource بيرجّعها **مجمّعة مسبقاً حسب
| الوحدة** لا كقائمة مسطّحة — 14 مجموعة تحتوي 39 صلاحية:
|
|   [{ module: 'plans', permissions: [{ id, name, key }, ...] }, ...]
|
| ولاحظ إن عناصرها ما فيها module (هو على المجموعة)، بينما صلاحيات
| الدور في RoleResource فيها module لكل عنصر. الشكلان مختلفان.
*/

export type PermissionGroup = {
  module: string
  permissions: Array<Pick<Permission, 'id' | 'name' | 'key'>>
}

export async function listPermissionGroups(): Promise<PermissionGroup[]> {
  const { data } = await api.get('/admin/admins/role-permissions')
  return unwrap<{ permissions: PermissionGroup[] }>(data).permissions
}
