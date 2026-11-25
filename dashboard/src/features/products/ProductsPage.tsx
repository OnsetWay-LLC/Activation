import { useState, type FormEvent, type ReactNode } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime } from '@/lib/date'
import {
  createProduct,
  deleteProduct,
  getLicenseKey,
  listDeliveries,
  listProducts,
  pingProduct,
  retryDelivery,
  rotateSecret,
  updateProduct,
  type PingResult,
  type Product,
  type ProductPayload,
} from './api'

/*
|--------------------------------------------------------------------------
| Products
|--------------------------------------------------------------------------
|
| كل منتج (صالون، مطعم…) نظام مستقل بيربط حاله بخدمة التفعيل عبر HTTP
| موقّع: نرسله طلب إنشاء المستأجر (provision) وأحداث الاشتراك، وهو
| بيسألنا عن الترخيص والاشتراك عبر Product API.
|
| السر بيظهر مرة وحدة (إنشاء/تدوير) — لازم ينحط بإعدادات المنتج فوراً.
|
*/

export default function ProductsPage() {
  const queryClient = useQueryClient()
  const [editing, setEditing] = useState<Product | null | undefined>(undefined)
  const [secret, setSecret] = useState<{ product: string; value: string } | null>(null)
  const [open, setOpen] = useState<Product | null>(null)

  const products = useQuery({ queryKey: ['products'], queryFn: listProducts })
  const refresh = () => queryClient.invalidateQueries({ queryKey: ['products'] })

  const save = useMutation({
    mutationFn: async (payload: ProductPayload) => {
      if (editing) {
        await updateProduct(editing.id, payload)
        return null
      }
      const created = await createProduct(payload)
      return { product: created.name, value: created.webhook_secret }
    },
    onSuccess: (shown) => {
      void refresh()
      setEditing(undefined)
      if (shown) setSecret(shown)
    },
  })

  if (editing !== undefined) {
    return (
      <div className="mx-auto max-w-[900px] px-6 py-9">
        <h1 className="font-display text-2xl text-charcoal">{editing ? `Edit ${editing.name}` : 'Add product'}</h1>
        <p className="mt-2 text-sm text-muted">
          The product receives a signed provisioning request when a customer is activated, and signed events when the
          subscription changes.
        </p>
        <Card className="mt-6 p-6 sm:p-7">
          <ProductForm
            product={editing}
            busy={save.isPending}
            error={save.isError ? errorMessage(save.error) : null}
            onCancel={() => setEditing(undefined)}
            onSave={(payload) => save.mutate(payload)}
          />
        </Card>
      </div>
    )
  }

  if (open) {
    return <ProductDetails product={open} onBack={() => setOpen(null)} onSecret={setSecret} secret={secret} clearSecret={() => setSecret(null)} />
  }

  return (
    <div className="mx-auto max-w-[1400px] px-6 py-9">
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl text-charcoal">Products</h1>
          <p className="mt-2 max-w-[44rem] text-sm text-muted">
            Each system sold through this activation service. Plans, registrations and customers belong to one product.
          </p>
        </div>
        <Button onClick={() => setEditing(null)}>Add product</Button>
      </div>

      {secret && <SecretNotice secret={secret} onClose={() => setSecret(null)} />}

      <div className="mt-7 grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        {products.isPending ? (
          <TableSkeleton rows={3} cols={3} />
        ) : products.isError ? (
          <ErrorState message={errorMessage(products.error)} onRetry={() => products.refetch()} />
        ) : products.data.length === 0 ? (
          <EmptyState title="No products yet" hint="Add the first system (for example the salon or the restaurant)." />
        ) : (
          products.data.map((p) => (
            <Card key={p.id} className={'flex flex-col p-5 ' + (p.is_active ? '' : 'opacity-60')}>
              <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                  <div className="truncate text-[15px] font-medium text-charcoal">{p.name}</div>
                  <div className="mt-0.5 font-mono text-[11.5px] text-greige">
                    {p.code} · {p.tenant_code_prefix}-000001
                  </div>
                </div>
                {!p.is_active && (
                  <span className="rounded-full border border-line bg-sand-50 px-2 py-0.5 text-[10.5px] tracking-[0.1em] text-greige uppercase">
                    Inactive
                  </span>
                )}
              </div>
              <dl className="mt-4 grid grid-cols-2 gap-3 text-[13px]">
                <div>
                  <dt className="text-[10.5px] tracking-[0.1em] text-greige uppercase">Plans</dt>
                  <dd className="text-charcoal tabular-nums">{p.plans_count}</dd>
                </div>
                <div>
                  <dt className="text-[10.5px] tracking-[0.1em] text-greige uppercase">Customers</dt>
                  <dd className="text-charcoal tabular-nums">{p.tenants_count}</dd>
                </div>
              </dl>
              <p dir="ltr" className="mt-3 truncate font-mono text-[12px] text-muted" title={p.provision_url}>
                {p.provision_url}
              </p>
              <div className="mt-auto flex justify-end gap-2 pt-4">
                <Button variant="secondary" onClick={() => setEditing(p)}>
                  Edit
                </Button>
                <Button onClick={() => setOpen(p)}>Open</Button>
              </div>
            </Card>
          ))
        )}
      </div>

      <LicenseKeyCard />
    </div>
  )
}

/* ------------------------------------------------------------------ */

function ProductForm({
  product,
  busy,
  error,
  onCancel,
  onSave,
}: {
  product: Product | null
  busy: boolean
  error: string | null
  onCancel: () => void
  onSave: (payload: ProductPayload) => void
}) {
  const [form, setForm] = useState({
    code: product?.code ?? '',
    name: product?.name ?? '',
    description: product?.description ?? '',
    app_url: product?.app_url ?? '',
    provision_url: product?.provision_url ?? '',
    webhook_url: product?.webhook_url ?? '',
    tenant_code_prefix: product?.tenant_code_prefix ?? '',
    is_active: product?.is_active ?? true,
  })
  const set = (key: keyof typeof form) => (e: { target: { value: string } }) => setForm({ ...form, [key]: e.target.value })
  const orNull = (v: string) => (v.trim() === '' ? null : v.trim())

  function submit(e: FormEvent) {
    e.preventDefault()
    onSave({
      ...(product ? {} : { code: form.code.trim() }),
      name: form.name.trim(),
      description: orNull(form.description),
      app_url: orNull(form.app_url),
      provision_url: form.provision_url.trim(),
      webhook_url: orNull(form.webhook_url),
      tenant_code_prefix: orNull(form.tenant_code_prefix),
      is_active: form.is_active,
    })
  }

  return (
    <form onSubmit={submit} className="grid gap-5 sm:grid-cols-2">
      <Labeled label="Code" hint="Lowercase, used by the product and the client site. Cannot change later.">
        <Input dir="ltr" value={form.code} onChange={set('code')} disabled={!!product} required placeholder="restaurant" />
      </Labeled>
      <Labeled label="Name">
        <Input value={form.name} onChange={set('name')} required placeholder="Restaurant RMS" />
      </Labeled>
      <Labeled label="Provisioning URL" hint="Receives tenant.provision — must reply 2xx." wide>
        <Input dir="ltr" type="url" value={form.provision_url} onChange={set('provision_url')} required placeholder="https://rms.example.com/internal/activation/provision" />
      </Labeled>
      <Labeled label="Events URL" hint="Receives subscription events. Empty = the provisioning URL." wide>
        <Input dir="ltr" type="url" value={form.webhook_url} onChange={set('webhook_url')} placeholder="https://rms.example.com/internal/activation/events" />
      </Labeled>
      <Labeled label="App URL" hint="Where the customer goes after activation.">
        <Input dir="ltr" type="url" value={form.app_url} onChange={set('app_url')} placeholder="https://app.rms.example.com" />
      </Labeled>
      <Labeled label="Customer code prefix" hint="Up to 6 letters/digits, e.g. RMS → RMS-000123.">
        <Input dir="ltr" value={form.tenant_code_prefix} onChange={set('tenant_code_prefix')} maxLength={6} />
      </Labeled>
      <Labeled label="Description" wide>
        <Input value={form.description} onChange={set('description')} />
      </Labeled>
      <label className="flex items-center gap-2 text-sm text-charcoal sm:col-span-2">
        <input type="checkbox" checked={form.is_active} onChange={(e) => setForm({ ...form, is_active: e.target.checked })} />
        Active — inactive products accept no new registrations or activations.
      </label>
      {error && (
        <p role="alert" className="text-sm text-danger sm:col-span-2">
          {error}
        </p>
      )}
      <div className="flex justify-end gap-2 sm:col-span-2">
        <Button type="button" variant="ghost" onClick={onCancel}>
          Cancel
        </Button>
        <Button type="submit" loading={busy}>
          Save
        </Button>
      </div>
    </form>
  )
}

function Labeled({ label, hint, wide, children }: { label: string; hint?: string; wide?: boolean; children: ReactNode }) {
  return (
    <div className={wide ? 'sm:col-span-2' : ''}>
      <label className="mb-1.5 block text-[11px] font-medium tracking-[0.16em] text-greige uppercase">{label}</label>
      {children}
      {hint && <p className="mt-1 text-[12px] text-muted">{hint}</p>}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function SecretNotice({ secret, onClose }: { secret: { product: string; value: string }; onClose: () => void }) {
  return (
    <Card className="mt-6 border-mocha/40 p-5">
      <div className="text-[15px] font-medium text-charcoal">Webhook secret for {secret.product}</div>
      <p className="mt-1 text-[13px] text-muted">
        Copy it into the product settings now (ACTIVATION_WEBHOOK_SECRET). It will not be shown again.
      </p>
      <div className="mt-3 flex items-center justify-between gap-3 rounded-lg border border-line bg-sand-50/60 px-3.5 py-3">
        <span dir="ltr" className="min-w-0 font-mono text-[13px] break-all text-charcoal">
          {secret.value}
        </span>
        <CopyButton value={secret.value} />
      </div>
      <div className="mt-3 flex justify-end">
        <Button variant="secondary" onClick={onClose}>
          I saved it
        </Button>
      </div>
    </Card>
  )
}

function LicenseKeyCard() {
  const key = useQuery({ queryKey: ['license-key'], queryFn: getLicenseKey, retry: false })

  return (
    <Card className="mt-10 p-5">
      <div className="flex items-center justify-between gap-3">
        <div>
          <div className="text-[15px] font-medium text-charcoal">License public key</div>
          <p className="mt-1 text-[13px] text-muted">
            Products verify license tokens (RS256) with this key. It is also served at
            <span dir="ltr" className="font-mono"> /api/product/v1/license/public-key</span>.
          </p>
        </div>
        {key.data && <CopyButton value={key.data.public_key} />}
      </div>
      {key.isError ? (
        <p className="mt-3 text-sm text-danger">{errorMessage(key.error)} — run php artisan license:keys on the server.</p>
      ) : (
        <pre dir="ltr" className="mt-3 overflow-x-auto rounded-lg bg-sand-50/60 p-3 text-[11.5px] text-charcoal">
          {key.data?.public_key ?? '…'}
        </pre>
      )}
    </Card>
  )
}

/* ------------------------------------------------------------------ */

function ProductDetails({
  product,
  onBack,
  onSecret,
  secret,
  clearSecret,
}: {
  product: Product
  onBack: () => void
  onSecret: (s: { product: string; value: string }) => void
  secret: { product: string; value: string } | null
  clearSecret: () => void
}) {
  const queryClient = useQueryClient()
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [ping, setPing] = useState<PingResult | null>(null)

  const deliveries = useQuery({
    queryKey: ['product-deliveries', product.id, status, page],
    queryFn: () => listDeliveries(product.id, status, page),
  })

  const doPing = useMutation({ mutationFn: () => pingProduct(product.id), onSuccess: setPing })
  const rotate = useMutation({
    mutationFn: () => rotateSecret(product.id),
    onSuccess: (value) => onSecret({ product: product.name, value }),
  })
  const retry = useMutation({
    mutationFn: (deliveryId: number) => retryDelivery(product.id, deliveryId),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['product-deliveries', product.id] }),
  })
  const remove = useMutation({
    mutationFn: () => deleteProduct(product.id),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['products'] })
      onBack()
    },
  })

  return (
    <div className="mx-auto max-w-[1200px] px-6 py-9">
      <button type="button" onClick={onBack} className="text-[12px] tracking-[0.1em] text-mocha uppercase">
        ← Products
      </button>
      <div className="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
          <h1 className="font-display text-2xl text-charcoal">{product.name}</h1>
          <p className="mt-1 font-mono text-[12px] text-greige">{product.code}</p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Button variant="secondary" onClick={() => doPing.mutate()} loading={doPing.isPending}>
            Send test ping
          </Button>
          <Button
            variant="secondary"
            loading={rotate.isPending}
            onClick={() => {
              if (window.confirm('Rotate the secret? The product stops accepting our requests until you update it.')) rotate.mutate()
            }}
          >
            Rotate secret
          </Button>
          <Button
            variant="ghost"
            loading={remove.isPending}
            disabled={product.plans_count > 0 || product.tenants_count > 0}
            title={product.plans_count > 0 || product.tenants_count > 0 ? 'Products with plans or customers cannot be deleted.' : undefined}
            onClick={() => {
              if (window.confirm(`Delete ${product.name}?`)) remove.mutate()
            }}
          >
            Delete
          </Button>
        </div>
      </div>

      {secret && <SecretNotice secret={secret} onClose={clearSecret} />}
      {(rotate.isError || remove.isError || doPing.isError) && (
        <p role="alert" className="mt-4 text-sm text-danger">
          {errorMessage(rotate.error ?? remove.error ?? doPing.error)}
        </p>
      )}
      {ping && (
        <Card className="mt-6 p-4">
          <div className={'text-sm font-medium ' + (ping.ok ? 'text-success' : 'text-danger')}>
            {ping.ok ? 'Product reachable' : 'Ping failed'} {ping.status ? `· HTTP ${ping.status}` : ''}
          </div>
          {ping.body && (
            <pre dir="ltr" className="mt-2 overflow-x-auto text-[11.5px] text-muted">
              {ping.body}
            </pre>
          )}
        </Card>
      )}

      <div className="mt-9 flex items-center gap-3">
        <h2 className="text-[11px] font-medium tracking-[0.2em] text-greige uppercase">Webhook deliveries</h2>
        <span aria-hidden className="h-px flex-1 bg-line" />
        <select
          value={status}
          onChange={(e) => {
            setStatus(e.target.value)
            setPage(1)
          }}
          className="rounded-lg border border-line bg-surface px-2 py-1 text-sm text-charcoal"
        >
          <option value="">All</option>
          <option value="pending">Pending</option>
          <option value="delivered">Delivered</option>
          <option value="failed">Failed</option>
        </select>
      </div>

      <Card className="mt-4 overflow-x-auto">
        {deliveries.isPending ? (
          <TableSkeleton rows={5} cols={6} />
        ) : deliveries.isError ? (
          <ErrorState message={errorMessage(deliveries.error)} onRetry={() => deliveries.refetch()} />
        ) : deliveries.data.items.length === 0 ? (
          <EmptyState title="No deliveries" />
        ) : (
          <table className="w-full text-left text-[13px]">
            <thead className="text-[10.5px] tracking-[0.1em] text-greige uppercase">
              <tr>
                <th className="px-4 py-3">Event</th>
                <th className="px-4 py-3">Customer</th>
                <th className="px-4 py-3">Status</th>
                <th className="px-4 py-3">Attempts</th>
                <th className="px-4 py-3">Last result</th>
                <th className="px-4 py-3">Created</th>
                <th className="px-4 py-3" />
              </tr>
            </thead>
            <tbody>
              {deliveries.data.items.map((d) => (
                <tr key={d.id} className="border-t border-line">
                  <td className="px-4 py-3 font-mono text-[12px]">{d.event}</td>
                  <td className="px-4 py-3">{d.tenant ? `${d.tenant.name} (${d.tenant.code})` : '—'}</td>
                  <td className="px-4 py-3">{d.status}</td>
                  <td className="px-4 py-3 tabular-nums">{d.attempts}</td>
                  <td className="max-w-[260px] truncate px-4 py-3 text-muted" title={d.last_error ?? ''}>
                    {d.last_status_code ? `HTTP ${d.last_status_code}` : ''} {d.last_error ?? ''}
                  </td>
                  <td className="px-4 py-3 text-muted">{d.created_at ? formatDateTime(d.created_at) : '—'}</td>
                  <td className="px-4 py-3 text-right">
                    {d.status !== 'delivered' && (
                      <Button variant="ghost" loading={retry.isPending && retry.variables === d.id} onClick={() => retry.mutate(d.id)}>
                        Retry
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </Card>

      {deliveries.data && deliveries.data.lastPage > 1 && (
        <div className="mt-4 flex justify-end gap-2">
          <Button variant="secondary" disabled={page <= 1} onClick={() => setPage(page - 1)}>
            Previous
          </Button>
          <Button variant="secondary" disabled={page >= deliveries.data.lastPage} onClick={() => setPage(page + 1)}>
            Next
          </Button>
        </div>
      )}
    </div>
  )
}

function CopyButton({ value }: { value: string }) {
  const [copied, setCopied] = useState(false)

  return (
    <button
      type="button"
      onClick={async () => {
        try {
          await navigator.clipboard.writeText(value)
          setCopied(true)
          window.setTimeout(() => setCopied(false), 1600)
        } catch {
          /* الحافظة محجوبة — النص ظاهر وقابل للتحديد */
        }
      }}
      className="shrink-0 text-[10.5px] tracking-[0.1em] text-mocha uppercase transition-colors hover:text-mocha-dark"
    >
      {copied ? 'Copied' : 'Copy'}
    </button>
  )
}
