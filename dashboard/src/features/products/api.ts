import { api, unwrap, unwrapPage, type Paginated } from '@/lib/api'

/*
| المنتجات (صالون، مطعم، …) اللي بتشتغل على خدمة التفعيل.
| routes/project_admin.php تحت api/admin/products.
|
| سر الويبهوك بيرجع مرة وحدة بس: عند الإنشاء وعند التدوير.
| القراءة العادية ما بترجّعه أبداً.
*/

export type Product = {
  id: number
  code: string
  name: string
  description: string | null
  app_url: string | null
  provision_url: string
  webhook_url: string | null
  tenant_code_prefix: string
  is_active: boolean
  plans_count: number
  tenants_count: number
  created_at: string | null
}

export type ProductPayload = {
  code?: string
  name: string
  description: string | null
  app_url: string | null
  provision_url: string
  webhook_url: string | null
  tenant_code_prefix: string | null
  is_active: boolean
}

export type Delivery = {
  id: number
  event: string
  status: 'pending' | 'delivered' | 'failed'
  attempts: number
  last_status_code: number | null
  last_error: string | null
  tenant: { id: string; code: string; name: string } | null
  next_attempt_at: string | null
  delivered_at: string | null
  created_at: string | null
}

export type PingResult = { ok: boolean; status: number | null; body: string }

export async function listProducts(): Promise<Product[]> {
  const { data } = await api.get('/admin/products')
  return unwrap<Product[]>(data) ?? []
}

export async function createProduct(payload: ProductPayload): Promise<Product & { webhook_secret: string }> {
  const { data } = await api.post('/admin/products', payload)
  return unwrap(data)
}

export async function updateProduct(id: number, payload: ProductPayload): Promise<Product> {
  const { data } = await api.patch(`/admin/products/${id}`, payload)
  return unwrap(data)
}

export async function deleteProduct(id: number): Promise<void> {
  await api.delete(`/admin/products/${id}`)
}

export async function rotateSecret(id: number): Promise<string> {
  const { data } = await api.post(`/admin/products/${id}/rotate-secret`)
  return unwrap<{ webhook_secret: string }>(data).webhook_secret
}

export async function pingProduct(id: number): Promise<PingResult> {
  const { data } = await api.post(`/admin/products/${id}/ping`)
  return unwrap(data)
}

export async function listDeliveries(id: number, status: string, page: number): Promise<Paginated<Delivery>> {
  const { data } = await api.get(`/admin/products/${id}/deliveries`, { params: { status: status || undefined, page } })
  return unwrapPage<Delivery>(data)
}

export async function retryDelivery(id: number, deliveryId: number): Promise<void> {
  await api.post(`/admin/products/${id}/deliveries/${deliveryId}/retry`)
}

export async function getLicenseKey(): Promise<{ public_key: string; issuer: string }> {
  const { data } = await api.get('/admin/products/license-key')
  return unwrap(data)
}
