import { api, unwrap } from '@/lib/api'
import type { MailSettings, UpdateMailSettingsPayload } from './types'

/*
| api/admin/settings/mail — ثلاث نقاط بثلاث صلاحيات منفصلة:
| mail-settings.view · mail-settings.update · mail-settings.test
*/

/*
| بترجع null لو ما انضبطت الإعدادات بعد — الكنترولر بيرجّع
| { "data": null } حرفياً، مش 404. الشاشة لازم تتعامل مع الحالتين.
*/
export async function getMailSettings(): Promise<MailSettings | null> {
  const { data } = await api.get('/admin/settings/mail')
  return unwrap<MailSettings | null>(data)
}

export async function updateMailSettings(
  payload: UpdateMailSettingsPayload,
): Promise<MailSettings> {
  const { data } = await api.patch('/admin/settings/mail', payload)
  return unwrap<MailSettings>(data)
}

/*
| بيبعت رسالة حقيقية على العنوان المعطى باستخدام الإعدادات
| **المحفوظة** — مش اللي في النموذج. sendTest() بتنادي apply()
| اللي بتقرأ من قاعدة البيانات.
|
| الفشل بيرجع 422 مع errors.smtp، فـerrorMessage() بتلتقطه.
*/
export async function sendTestEmail(email: string): Promise<string> {
  const { data } = await api.post('/admin/settings/mail/test', { email })
  return (data as { message?: string }).message ?? 'Test email sent.'
}
