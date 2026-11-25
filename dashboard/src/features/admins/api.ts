import { api, unwrap } from '@/lib/api'
import type { PermissionGroup } from '@/features/roles/api'

/*
| مشتقة من App\ProjectAdmin\Resources\Admins\AdminDetailsResource.
|
| 'permissions' هون هي الصلاحيات **المباشرة** فقط (directPermissions)
| — الصلاحيات الجاية من الدور مش ضمنها. يعني الأدمن عملياً بيملك
| اتحاد الاثنين، والشاشة لازم توضّح الفرق وإلا بتوحي إنه بلا صلاحيات.
*/

export type AdminRoleRef = {
  id: number | null
  name: string | null
  key: string | null
}

export type Admin = {
  id: number
  name: string
  email: string
  role: AdminRoleRef
  /** مفاتيح الصلاحيات المباشرة — زيادة على صلاحيات الدور. */
  permissions: string[]
  status: 'active' | 'inactive'
  created_at: string | null
}

export type RoleOption = {
  id: number
  name: string
  key: string
  description: string | null
}

export type CreateAdminPayload = {
  name: string
  email: string
  password: string
  role_id: number
  permissions?: string[]
}

export type UpdateAdminPayload = Partial<{
  name: string
  email: string
  role_id: number
  status: 'active' | 'inactive'
  permissions: string[]
}>

/* ------------------------------------------------------------------ */

export async function listAdmins(): Promise<Admin[]> {
  const { data } = await api.get('/admin/admins')
  return unwrap<Admin[]>(data)
}

export async function showAdmin(id: number): Promise<Admin> {
  const { data } = await api.get(`/admin/admins/${id}`)
  return unwrap<Admin>(data)
}

export async function createAdmin(payload: CreateAdminPayload): Promise<Admin> {
  const { data } = await api.post('/admin/admins', payload)
  return unwrap<Admin>(data)
}

export async function updateAdmin(id: number, payload: UpdateAdminPayload): Promise<Admin> {
  const { data } = await api.patch(`/admin/admins/${id}`, payload)
  return unwrap<Admin>(data)
}

export async function deleteAdmin(id: number): Promise<void> {
  await api.delete(`/admin/admins/${id}`)
}

/*
| خيارات الإنشاء: الأدوار المتاحة + الصلاحيات مجمّعة حسب الوحدة.
| ملاحظة: القائمة بتستثني دور super_admin عمداً في الباك إند، فما
| بينقدر ينعطى لأدمن جديد من هون.
*/
export async function getAdminOptions(): Promise<{
  roles: RoleOption[]
  permissions: PermissionGroup[]
}> {
  const { data } = await api.get('/admin/admins/role-permissions')
  return unwrap(data)
}
