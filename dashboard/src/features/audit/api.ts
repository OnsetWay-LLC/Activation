import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'
import type { AuditFilters, AuditLog } from './types'

/*
| api/admin/audit-logs — قراءة فقط، الاثنين تحت صلاحية audit-logs.view.
|
| ملاحظة: show بترجّع نفس الشكل اللي بترجّعه index لكل صف — نفس
| الـResource بلا حقول زيادة. فالشاشة بتوسّع الصف من البيانات
| المحمّلة أصلاً بدل ما تعمل طلب تاني بنفس المحتوى.
*/

export async function listAuditLogs(filters: AuditFilters): Promise<Paginated<AuditLog>> {
  const { data } = await api.get('/admin/audit-logs', { params: filters })
  return unwrapPage<AuditLog>(data)
}

export async function showAuditLog(id: number): Promise<AuditLog> {
  const { data } = await api.get(`/admin/audit-logs/${id}`)
  return unwrap<AuditLog>(data)
}
