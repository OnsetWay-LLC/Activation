/*
|--------------------------------------------------------------------------
| Action keys
|--------------------------------------------------------------------------
|
| كل مفتاح شكله "module.verb". بدل خريطة تسميات لكل مفتاح — وهاي
| بتصير قديمة أول ما ينضاف إجراء جديد في الباك إند — منفكّ المفتاح
| ومنشتقّ العرض من الفعل نفسه.
|
| النتيجة إن أي مفتاح جديد بيظهر مفهوم بلا ما نلمس هذا الملف:
| "subscriptions.renewed" بتطلع "Renewed · subscriptions" تلقائياً.
|
*/

export type ActionTone = 'create' | 'update' | 'destroy' | 'neutral'

/*
| الأفعال اللي بتضيف أو بتأكّد، مقابل اللي بتشيل أو بترفض. اللي
| مش في القائمتين بياخد نبرة محايدة.
*/
const CREATE_VERBS = new Set(['created', 'approved', 'verified', 'restored', 'retried'])
const DESTROY_VERBS = new Set(['deleted', 'rejected', 'expired', 'reaped'])

export function splitAction(actionKey: string): { module: string; verb: string } {
  const dot = actionKey.indexOf('.')

  if (dot === -1) return { module: actionKey, verb: '' }

  return {
    module: actionKey.slice(0, dot),
    verb: actionKey.slice(dot + 1),
  }
}

export function actionTone(actionKey: string): ActionTone {
  const { verb } = splitAction(actionKey)

  if (CREATE_VERBS.has(verb)) return 'create'
  if (DESTROY_VERBS.has(verb)) return 'destroy'
  if (verb === 'updated') return 'update'

  return 'neutral'
}

/** "plans.created" → "Created" · "mail_settings.tested" → "Tested" */
export function actionVerb(actionKey: string): string {
  const { verb } = splitAction(actionKey)
  if (verb === '') return actionKey

  return verb.charAt(0).toUpperCase() + verb.slice(1).replace(/[_-]/g, ' ')
}

/** "mail_settings" → "mail settings" · "admin_role" → "admin role" */
export function humanize(value: string | null | undefined): string {
  if (!value) return '—'
  return value.replace(/[_-]/g, ' ')
}

/*
|--------------------------------------------------------------------------
| Filter options
|--------------------------------------------------------------------------
|
| فلترا action_key و entity_type في الباك إند تطابق تام على نص حرّ،
| وما في نقطة بترجّع القيم المتاحة. فالقوائم تحت مأخوذة من ثوابت
| actionKey: و entityType: الموجودة في الكود.
|
| **لازم تتحدّث لما ينضاف إجراء جديد في الباك إند.** لو انضاف ولا
| انحدّثت، الفلتر بس ما بيعرضه — الصفوف بتضل تظهر في القائمة
| وبتنقرأ صح، لأن التسميات مشتقّة مش مخزّنة.
|
*/

export const ACTION_KEYS = [
  'activations.generated',
  'activations.reaped',
  'activations.resent',
  'activations.retried',
  'activations.sent',
  'admins.created',
  'admins.deleted',
  'admins.updated',
  'mail_settings.tested',
  'mail_settings.updated',
  'payments.rejected',
  'payments.verified',
  'plans.created',
  'plans.deleted',
  'plans.restored',
  'plans.updated',
  'quotes.approved',
  'quotes.rejected',
  'quotes.sent',
  'quotes.updated',
  'registrations.deleted',
  'registrations.updated',
  'roles.created',
  'roles.deleted',
  'roles.updated',
  'subscriptions.expired',
] as const

export const ENTITY_TYPES = [
  'activation',
  'admin_role',
  'admin_user',
  'mail_setting',
  'payment',
  'plan',
  'quote',
  'registration_user',
  'subscription',
] as const
