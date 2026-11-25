import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'

/*
|--------------------------------------------------------------------------
| Tenants
|--------------------------------------------------------------------------
|
| عميل واحد = مستأجر واحد داخل منتج (صالون، مطعم…). قاعدة بياناته
| وبياناته التشغيلية عند المنتج نفسه، وهون بس الاشتراك والدفع.
|
|   GET /tenants        → Resource::collection  { data, links, meta }
|   GET /tenants/{id}   → { data } مصفوفة خام مش Resource
|
*/

export type TenantStatus = 'provisioning' | 'active' | 'failed' | 'suspended'

export type TenantRow = {
  /** UUID — الراوت عليه whereUuid. */
  id: string

  code: string | null
  business_name: string | null
  database_name: string | null
  external_ref: string | null
  product: { id: number; code: string; name: string } | null
  status: TenantStatus

  owner: {
    id: number | null
    name: string | null
    email: string | null
    phone: string | null
  }

  provisioning: {
    started_at: string | null
    completed_at: string | null
  }

  activated_at: string | null
  setup_completed_at: string | null
  created_at: string | null
  updated_at: string | null
}

/*
| تفاصيل المستأجر. الحقول جاية من TenantService::show، وهي **مش**
| Resource — مصفوفة مبنيّة يدوياً، فأسماء الحقول بتفرق عن القائمة
| (مثلاً name هون مقابل business_name هناك).
|
*/
export type TenantDetails = {
  id: string
  code: string | null
  name: string | null
  status: TenantStatus

  owner: { id: number; name: string; email: string; phone: string | null } | null

  subscription: {
    id: number
    billing_period: string | null
    status: string
    user_limit: number | null
    branch_limit: number | null
    starts_at: string | null
    expires_at: string | null
    last_renewed_at: string | null

    /** حد المستودعات الإضافية (الافتراضي خارجه). */
    warehouse_limit?: number | null

    /** تخفيض مدفوع بيستنّى آخر الفترة المدفوعة. */
    pending_change?: { plan: string | null; effective_at: string | null } | null

    /** سجل التجديد/الترقية/التخفيض — الأحدث أولاً (آخر 20). */
    history?: SubscriptionHistoryEntry[]
  } | null

  plan: {
    id: number
    name: string
    user_limit: number | null
    branch_limit: number | null
    price_per_user: string | null
    price_per_branch: string | null
    quote_enabled: boolean
    is_active: boolean
  } | null

  payments: { total: number; data: Array<Record<string, unknown>> }

  product: { id: number; code: string; name: string } | null
  external_ref: string | null

  lifecycle: Record<string, string | null>
}

export type SubscriptionHistoryEntry = {
  action: 'renewed' | 'upgraded' | 'downgrade_scheduled' | 'downgraded' | string
  from_plan_id: number | null
  to_plan_id: number | null
  from_plan?: string | null
  to_plan?: string | null
  new_limits: { users?: number; branches?: number; warehouses?: number } | null
  /** كم انوقف من كل نوع لما صار التخفيض ساري. */
  deactivated: { users?: number; branches?: number; warehouses?: number } | null
  effective_at: string | null
  at: string | null
}

export type TenantFilters = {
  search?: string
  status?: string
  product_id?: number
  page?: number
  per_page?: number
}

export async function listTenants(filters: TenantFilters): Promise<Paginated<TenantRow>> {
  const { data } = await api.get('/admin/tenants', { params: filters })
  return unwrapPage<TenantRow>(data)
}

export async function showTenant(id: string): Promise<TenantDetails> {
  const { data } = await api.get(`/admin/tenants/${id}`)
  return unwrap<TenantDetails>(data)
}
