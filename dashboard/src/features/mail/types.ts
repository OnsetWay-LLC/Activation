/*
|--------------------------------------------------------------------------
| Mail Settings Types
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\MailSetting\MailSettingResource.
|
| الـ Resource ما بترجّع كلمة المرور أبداً — بترجّع بدالها
| password_configured، يعني "في وحدة محفوظة" بلا ما تكشفها. الشاشة
| مبنية على هاد: الحقل بيضل فاضي، والفراغ معناه "خلّي القديمة".
|
*/

export type MailEncryption = 'tls' | 'ssl'

export type MailSettings = {
  id: number

  /** مثبّت على 'smtp' في الخدمة — بينعرض وما بينعدّل. */
  mailer: string

  host: string
  port: number
  encryption: MailEncryption

  username: string

  /** في كلمة مرور محفوظة؟ القيمة نفسها ما بتوصل للواجهة. */
  password_configured: boolean

  from_address: string
  from_name: string

  /*
  | لما تكون false، MailConfigurationService::apply() بترجّع null
  | والتطبيق بيرجع لإعدادات .env — مش بيوقف الإرسال.
  */
  is_active: boolean

  updated_by: { id: number; name: string } | null
  updated_at: string | null
}

/*
| password اختيارية عن قصد: لو ما انبعتت أو انبعتت فاضية، الخدمة
| بتحذفها من الحمولة وبتحتفظ بالمحفوظة. بس أول مرة بتنضبط فيها
| الإعدادات لازم تنبعت، وإلا الخدمة بترمي خطأ تحقق.
*/
export type UpdateMailSettingsPayload = {
  host: string
  port: number
  encryption: MailEncryption
  username: string
  password?: string
  from_address: string
  from_name: string
  is_active: boolean
}
