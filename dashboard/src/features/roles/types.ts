/* مشتقة من App\ProjectAdmin\Resources\Roles\RoleResource */

export type Permission = {
  id: number
  name: string
  key: string
  module: string
}

export type Role = {
  id: number
  name: string
  key: string
  description: string | null

  /*
  | is_system: أدوار مبنية في النظام. الباك إند بيرفض حذفها
  | (AdminRoleService::delete) فالواجهة بتخفي الزر بدل ما تستدعي وتفشل.
  */
  is_system: boolean
  is_active: boolean

  /* whenLoaded — بتيجي في show مش في index */
  permissions?: Permission[]

  /* whenCounted — ممكن تكون غائبة */
  admins_count?: number

  created_at: string | null
  updated_at: string | null
}

export type CreateRolePayload = {
  name: string
  description?: string | null
  /** مفاتيح لا معرّفات — 'exists:admin_permissions,key' في التحقق. */
  permissions: string[]
}

export type UpdateRolePayload = Partial<{
  name: string
  description: string | null
  is_active: boolean
  permissions: string[]
}>
