import type { AdminNotification } from './api'

/*
|--------------------------------------------------------------------------
| Notification presentation
|--------------------------------------------------------------------------
|
| النوع نصّ حرّ في قاعدة البيانات. المكتوب فعلياً حالياً نوعان فقط:
|
|   quote.created         Salon\QuoteService::create
|   activation.completed  ProvisionSalonTenantJob
|
| بس ما منبني على القائمة دي كخريطة مغلقة — أي نوع جديد بينضاف في
| الباك إند لازم يظهر مفهوم بلا تعديل هون. فالتسمية والنبرة مشتقّة
| من "domain.verb" زي ما عملنا في سجل التدقيق، والخريطة تحت بس
| للحالات اللي بدها صياغة أدق.
|
*/

type Tone = {
  label: string
  chip: string
  dot: string
}

const SUCCESS: Omit<Tone, 'label'> = {
  chip: 'border-success/25 bg-success/12 text-success',
  dot: 'bg-success',
}

const ATTENTION: Omit<Tone, 'label'> = {
  chip: 'border-warning/25 bg-warning/12 text-warning',
  dot: 'bg-warning',
}

const NEUTRAL: Omit<Tone, 'label'> = {
  chip: 'border-taupe/50 bg-sand text-muted',
  dot: 'bg-mocha',
}

const DANGER: Omit<Tone, 'label'> = {
  chip: 'border-danger/25 bg-danger/12 text-danger',
  dot: 'bg-danger',
}

const DONE_VERBS = new Set(['completed', 'verified', 'approved', 'activated'])
const BAD_VERBS = new Set(['failed', 'rejected', 'expired'])
const WAITING_VERBS = new Set(['created', 'requested', 'pending', 'submitted'])

export function toneFor(type: string): Tone {
  const verb = type.includes('.') ? type.slice(type.indexOf('.') + 1) : type
  const label = verb.charAt(0).toUpperCase() + verb.slice(1).replace(/[_-]/g, ' ')

  if (DONE_VERBS.has(verb)) return { label, ...SUCCESS }
  if (BAD_VERBS.has(verb)) return { label, ...DANGER }
  if (WAITING_VERBS.has(verb)) return { label, ...ATTENTION }

  return { label, ...NEUTRAL }
}

/*
| وين يوديك الإشعار.
|
| الباك إند بيحط 'screen' في data أحياناً (QuoteService بيحط
| screen: 'quotes')، بس مش دايماً — فمنجرّبه أولاً وبعدين منشتقّ
| من entity_type. ما في مسار لصفّ مفرد في هذه اللوحة، فالوجهة
| قائمة القسم.
*/
const ENTITY_ROUTES: Record<string, string> = {
  quote: '/quotes',
  payment: '/payments',
  subscription: '/subscriptions',
  activation: '/activations',
  registration_user: '/registrations',
  plan: '/plans',
  admin_user: '/admins',
  admin_role: '/roles',
  mail_setting: '/settings/mail',
  tenant: '/tenants',
  subscription_limit_request: '/limit-requests',
}

const SCREEN_ROUTES: Record<string, string> = {
  quotes: '/quotes',
  payments: '/payments',
  subscriptions: '/subscriptions',
  activations: '/activations',
  registrations: '/registrations',
  limit_requests: '/limit-requests',
}

export function routeForNotification(notification: AdminNotification): string | null {
  /* طلبات تعديل الحدود بتحمل مسارها الدقيق (الطلب نفسه، أو /payments لدفعته). */
  const path = notification.data?.path
  if (notification.type.startsWith('subscription_limit_') && typeof path === 'string' && path.startsWith('/')) {
    return path
  }

  const screen = notification.data?.screen

  if (typeof screen === 'string' && SCREEN_ROUTES[screen]) {
    return SCREEN_ROUTES[screen]
  }

  if (notification.entity_type && ENTITY_ROUTES[notification.entity_type]) {
    return ENTITY_ROUTES[notification.entity_type]
  }

  return null
}
