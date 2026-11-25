/*
| api/admin/limit-requests — طلبات صالونات لتعديل حدود اشتراكها (Upgrade/Downgrade).
| الدورة: pending (بدها سعر منك) ← quoted (عند الصالون) ← awaiting_payment
| (الدفعة بشاشة Payments) ← applied. أو rejected / declined / cancelled / expired.
*/
export type LimitResource = 'users' | 'branches' | 'warehouses'
export type LimitRequestStatus =
  | 'pending'
  | 'quoted'
  | 'awaiting_payment'
  | 'applied'
  | 'rejected'
  | 'declined'
  | 'cancelled'
  | 'expired'

export type Limits = Record<LimitResource, number>

export type AdminLimitRequest = {
  id: number
  resource: LimitResource
  direction: 'increase' | 'decrease'
  quantity: number
  current_limit: number
  requested_limit: number
  note: string | null
  status: LimitRequestStatus
  price: string | null
  suggested_price: string | null
  admin_note: string | null
  valid_until: string | null
  rejection_reason: string | null
  requested_by: { name: string | null; email: string | null }
  keep: Partial<Record<LimitResource, number[]>> | null
  created_at: string | null
  quoted_at: string | null
  responded_at: string | null
  applied_at: string | null
  payment: { id: number; status: string; method: string | null; amount: string; reference: string | null; rejection_reason: string | null } | null
  tenant: { id: string; name: string | null }
  owner: { id: number; name: string | null; email: string | null } | null
  subscription: {
    id: number
    plan: string | null
    status: string
    billing_period: string
    expires_at: string | null
    limits: Limits | null
    unit_price: string | null
  } | null
  quoted_by: string | null
  rejected_by: string | null
  order_id: number | null
}

export type LimitRequestFilters = {
  status?: string
  resource?: string
  search?: string
  page?: number
  per_page?: number
}
