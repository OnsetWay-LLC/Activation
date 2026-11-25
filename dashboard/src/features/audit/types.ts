/*
|--------------------------------------------------------------------------
| Audit Log Types
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\AuditLog\AuditLogResource.
|
| old_values و new_values أعمدة jsonb حرّة — كل خدمة بتكتب المفاتيح
| اللي تهمّها. فما في شكل ثابت، والشاشة بتتعامل معها كقاموس عام.
|
| القيم الحسّاسة بتنكتب '[redacted]' من الخدمات نفسها (كلمة مرور
| SMTP، توكنات التحقق) — القيمة الحقيقية ما بتوصل للسجل أصلاً.
|
*/

export type ChangeSet = Record<string, unknown> | null

export type AuditLog = {
  id: number

  /** null لو الإجراء صار من أمر مجدول مش من أدمن. */
  admin: {
    id: number
    name: string
    email: string
  } | null

  /** "plans.created" · "quotes.rejected" — وحدة ثم فعل. */
  action_key: string

  entity: {
    type: string | null
    /** عمود نصّي في قاعدة البيانات مش رقم. */
    id: string | null
  }

  changes: {
    old_values: ChangeSet
    new_values: ChangeSet
  }

  request: {
    ip_address: string | null
    user_agent: string | null
  }

  created_at: string | null
}

export type AuditFilters = {
  search?: string
  admin_user_id?: number
  action_key?: string
  entity_type?: string
  from_date?: string
  to_date?: string
  page?: number
  per_page?: number
}
