import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Admin Notifications
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\AdminNotificationResource و
| AdminNotificationController.
|
| كل النقاط تحت صلاحية notifications.view، وكلها مقيّدة بالأدمن
| المسجّل دخوله — الكنترولر بيفلتر على admin_user_id دايماً، فما في
| طريقة يشوف أدمن إشعارات غيره.
|
*/

export type AdminNotification = {
  id: number

  /** "quote.created" · "activation.completed" — بس هدول اثنين مكتوبين حالياً. */
  type: string

  title: string
  message: string

  entity_type: string | null
  /** عمود نصّي، مش رقم. */
  entity_id: string | null

  /** حمولة حرّة — AdminNotificationService بيكتب فيها screen و ids. */
  data: Record<string, unknown> | null

  is_read: boolean
  read_at: string | null
  created_at: string | null
}

export type NotificationFilters = {
  status?: 'unread' | 'read'
  page?: number
  per_page?: number
}

export async function listNotifications(
  filters: NotificationFilters,
): Promise<Paginated<AdminNotification>> {
  const { data } = await api.get('/admin/notifications', { params: filters })
  return unwrapPage<AdminNotification>(data)
}

/*
| ترجع { unread_count } مباشرة بلا مغلّف data — فما منمرّرها على
| unwrap، منقرأ الحقل كما هو.
*/
export async function getUnreadCount(): Promise<number> {
  const { data } = await api.get('/admin/notifications/unread-count')
  return (data as { unread_count?: number }).unread_count ?? 0
}

export async function markAsRead(id: number): Promise<AdminNotification> {
  const { data } = await api.patch(`/admin/notifications/${id}/read`)
  return unwrap<AdminNotification>(data)
}

/** ترجع عدد اللي انقرأ فعلاً، مش الإشعارات نفسها. */
export async function markAllAsRead(): Promise<number> {
  const { data } = await api.patch('/admin/notifications/read-all')
  return (data as { updated_count?: number }).updated_count ?? 0
}
