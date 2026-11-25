import { api, unwrapPage, type Paginated } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Subscriptions
|--------------------------------------------------------------------------
|
| مشتقة من App\ProjectAdmin\Resources\Subscription\SubscriptionResource.
|
| نقطة وحدة فقط: GET /admin/subscriptions. ما في show ولا تعديل ولا
| حذف — الاشتراك بينشأ من تأكيد الدفعة وبيتغيّر من مسار التفعيل أو
| من الأوامر المجدولة، مش من هون. فالشاشة للقراءة بالكامل.
|
*/

export type SubscriptionStatus =
  | 'pending_activation'
  | 'active'
  | 'suspended'
  | 'expired'
  | 'cancelled'

export type Subscription = {
  id: number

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

  order: {
    id: number | null
    status: string | null
    /** decimal cast — نص. */
    final_price: string | null
  }

  payment: {
    id: number | null
    method: string | null
    status: string | null
    amount: string | null
    paid_at: string | null
  }

  /** بيصير غير null بعد ما ينجح التجهيز. */
  tenant: {
    id: string
    code: string | null
    business_name: string | null
    database_name: string | null
    status: string | null
  } | null

  billing_period: string | null

  limits: {
    users: number | null
    branches: number | null
  }

  status: SubscriptionStatus

  starts_at: string | null
  expires_at: string | null
  last_renewed_at: string | null
  created_at: string | null
}

export type SubscriptionFilters = {
  search?: string
  status?: string
  billing_period?: string
  plan_id?: number
  page?: number
  per_page?: number
}

export async function listSubscriptions(
  filters: SubscriptionFilters,
): Promise<Paginated<Subscription>> {
  const { data } = await api.get('/admin/subscriptions', { params: filters })
  return unwrapPage<Subscription>(data)
}
