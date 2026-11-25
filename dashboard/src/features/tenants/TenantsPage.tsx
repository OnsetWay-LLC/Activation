import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { listProducts } from '@/features/products/api'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDate, formatDateTime, relativeTime } from '@/lib/date'
import { useDebounced } from '@/lib/useDebounced'
import { listTenants, type TenantRow } from './api'
import { StatusPill } from './StatusPill'
import { TenantDetails } from './TenantDetails'

/*
|--------------------------------------------------------------------------
| Tenants
|--------------------------------------------------------------------------
|
| الصالونات اللي انشأت فعلاً — كل واحد بقاعدة بيانات مستقلة.
|
| المستأجر بينشأ لما العميل يفتح رابط التفعيل، مش وقت الدفع. فالصف
| هون معناه إن التجهيز بدأ على الأقل.
|
| ما في إنشاء ولا تعديل ولا حذف في الباك إند — قراءة فقط.
|
*/

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'active', label: 'Live' },
  { value: 'provisioning', label: 'Setting up' },
  { value: 'failed', label: 'Setup failed' },
  /* مقبولة في الطلب بس ما في كود بيكتبها — بترجّع صفر لحد ما يتبنى الإيقاف */
  { value: 'suspended', label: 'Suspended' },
] as const

export default function TenantsPage() {
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)
  const [productId, setProductId] = useState<number | null>(null)
  const products = useQuery({ queryKey: ['products'], queryFn: listProducts })
  const [viewing, setViewing] = useState<string | null>(null)

  const debouncedSearch = useDebounced(search)

  const query = useQuery({
    queryKey: ['tenants', { search: debouncedSearch, status, productId, page }],
    queryFn: () =>
      listTenants({
        search: debouncedSearch || undefined,
        status: status || undefined,
        product_id: productId ?? undefined,
        page,
        per_page: 20,
      }),
  })

  const filtered = search !== '' || status !== '' || productId !== null

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl text-charcoal">Customers</h1>
          <p className="mt-1 text-sm text-muted">
            Every activated customer across the products, and how its provisioning went.
          </p>
        </div>

      </header>

      {/* ---------------------------------------------- filters */}
      <div className="mb-5 flex flex-wrap items-center gap-3">
        <div className="min-w-[240px] flex-1">
          <Input
            placeholder="Search customer, code or owner…"
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
          />
        </div>

        <select
          aria-label="Product"
          value={productId ?? ''}
          onChange={(e) => {
            setProductId(e.target.value === '' ? null : Number(e.target.value))
            setPage(1)
          }}
          className="rounded-lg border border-line bg-surface px-3 py-2 text-sm text-charcoal"
        >
          <option value="">All products</option>
          {(products.data ?? []).map((p) => (
            <option key={p.id} value={p.id}>
              {p.name}
            </option>
          ))}
        </select>

        <div className="flex flex-wrap gap-1.5">
          {STATUS_FILTERS.map((filter) => (
            <button
              key={filter.value}
              type="button"
              onClick={() => {
                setStatus(filter.value)
                setPage(1)
              }}
              aria-pressed={status === filter.value}
              className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                status === filter.value
                  ? 'border-charcoal bg-charcoal text-ivory'
                  : 'border-line bg-surface text-muted hover:bg-sand/50 hover:text-charcoal'
              }`}
            >
              {filter.label}
            </button>
          ))}
        </div>
      </div>

      {/* ---------------------------------------------- table */}
      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton cols={5} />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.items.length === 0 ? (
          <EmptyState
            title={filtered ? 'Nothing matches' : 'No customers yet'}
            hint={
              filtered
                ? 'Try a different search or clear the filters.'
                : 'A customer appears here once its owner opens the activation link.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[920px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Customer</th>
                  <th className="px-6 py-3 font-normal">Owner</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 font-normal">Setup</th>
                  <th className="px-6 py-3 font-normal">Live since</th>
                  <th className="px-6 py-3 text-right font-normal">&nbsp;</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((tenant) => (
                  <Row key={tenant.id} tenant={tenant} onView={() => setViewing(tenant.id)} />
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {query.data && query.data.lastPage > 1 && (
        <div className="mt-6 flex items-center justify-between text-sm text-muted">
          <span>
            Page {query.data.currentPage} of {query.data.lastPage} · {query.data.total} total
          </span>

          <div className="flex gap-2">
            <Button
              variant="secondary"
              disabled={page <= 1}
              onClick={() => setPage((p) => Math.max(1, p - 1))}
            >
              Previous
            </Button>
            <Button
              variant="secondary"
              disabled={page >= query.data.lastPage}
              onClick={() => setPage((p) => p + 1)}
            >
              Next
            </Button>
          </div>
        </div>
      )}

      {viewing !== null && (
        <TenantDetails tenantId={viewing} onClose={() => setViewing(null)} />
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Row({ tenant, onView }: { tenant: TenantRow; onView: () => void }) {
  const started = tenant.provisioning.started_at
  const finished = tenant.provisioning.completed_at

  /*
  | مدة التجهيز — مؤشر مفيد لما تبطئ. محسوبة هون لأن الباك إند
  | بيرجّع الطرفين بس.
  */
  const duration =
    started && finished
      ? Math.max(0, Math.round((new Date(finished).getTime() - new Date(started).getTime()) / 1000))
      : null

  /* التفاصيل من القاعدة المركزية — متاحة لأي حالة. */
  const canInspect = true

  return (
    <tr className="align-top hover:bg-sand/20">
      <td className="px-6 py-4">
        <p className="text-charcoal">{tenant.business_name ?? '—'}</p>
        <p className="mt-0.5 text-xs text-muted">
          {tenant.code ?? tenant.id.slice(0, 8)}
          {tenant.product ? ` · ${tenant.product.name}` : ''}
        </p>
      </td>

      <td className="px-6 py-4">
        <p className="text-charcoal">{tenant.owner.name ?? '—'}</p>
        <p className="mt-0.5 truncate text-xs text-muted">{tenant.owner.email ?? ''}</p>
      </td>

      <td className="px-6 py-4">
        <StatusPill status={tenant.status} />
      </td>

      <td className="px-6 py-4">
        {started ? (
          <>
            <p className="whitespace-nowrap text-charcoal" title={formatDateTime(started)}>
              {relativeTime(started)}
            </p>
            {/*
              "لسه شغّال" غلط للمستأجر الفاشل: provisioning_completed_at
              بيضل null بعد الفشل، فالغياب لحاله ما بيميّز بين الاثنين
              — الحالة هي اللي بتميّز.
            */}
            <p
              className={`mt-0.5 text-xs ${
                tenant.status === 'failed' && !finished ? 'text-danger' : 'text-muted'
              }`}
            >
              {finished
                ? duration !== null && duration < 600
                  ? `took ${duration}s`
                  : 'finished'
                : tenant.status === 'failed'
                  ? 'stopped partway'
                  : 'still running'}
            </p>
          </>
        ) : (
          <span className="text-xs text-greige">Not started</span>
        )}
      </td>

      <td className="px-6 py-4 whitespace-nowrap">
        {tenant.activated_at ? (
          <span className="text-charcoal" title={formatDateTime(tenant.activated_at)}>
            {formatDate(tenant.activated_at)}
          </span>
        ) : (
          <span className="text-greige">—</span>
        )}
      </td>

      <td className="px-6 py-4">
        <div className="flex justify-end">
          {canInspect ? (
            <Button variant="secondary" onClick={onView}>
              Inspect
            </Button>
          ) : (
            <span
              className="py-2 text-xs text-greige"
              title="Not available"
            >
              Not ready
            </span>
          )}
        </div>
      </td>
    </tr>
  )
}
