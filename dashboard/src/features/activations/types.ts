/*
| مشتقة حرفياً من App\ProjectAdmin\Resources\Activation\ActivationResource.
| لو تغيّر الـ Resource، هاد الملف هو المكان الوحيد اللي بده تعديل.
*/

/** الحالة المعروضة — مشتقّة في الباك إند، مش عمود مخزّن. */
export type ActivationDisplayStatus =
  | 'not_generated'
  | 'pending'
  | 'expired'
  | 'processing'
  | 'completed'
  | 'failed'

/** الحالة المخزّنة في subscriptions.status. */
export type SubscriptionStatus =
  | 'pending_activation'
  | 'active'
  | 'expired'
  | 'suspended'
  | 'cancelled'

export type ActivationRow = {
  subscription_id: number

  client: {
    id: number | null
    name: string | null
    email: string | null
    phone: string | null
  }

  plan: {
    id: number | null
    name: string | null
  }

  subscription: {
    status: SubscriptionStatus
    billing_period: string | null
    user_limit: number | null
    branch_limit: number | null
    tenant_id: string | null
  }

  activation: {
    id: number | null
    status: ActivationDisplayStatus
    expires_at: string | null
    generated_at: string | null
    sent_at: string | null
    used_at: string | null
    completed_at: string | null
    failure_reason: string | null
  }

  /*
  | الباك إند بيحسب هدول، فالواجهة ما بتعيد اشتقاق منطق الصلاحيات.
  | أي تغيير في قواعد العمل بيسري فوراً بلا تعديل واجهة.
  */
  actions: {
    can_generate: boolean
    can_send: boolean
  }
}

export type ActivationFilters = {
  search?: string
  status?: string
  per_page?: number
  page?: number
}

export type GenerateResult = {
  activation_id: number
  activation_url: string
  expires_at: string
}
