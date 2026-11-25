import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { MailIcon, PinIcon } from '@/components/icons'
import { errorMessage } from '@/lib/api'
import { formatDate, formatDateTime, relativeTime } from '@/lib/date'
import { useDebounced } from '@/lib/useDebounced'
import { deleteRegistration, listRegistrations } from './api'
import { RegistrationEditor } from './RegistrationEditor'
import { StatusPill } from './StatusPill'
import type { Registration } from './types'

/*
|--------------------------------------------------------------------------
| Registrations
|--------------------------------------------------------------------------
|
| كل شخص عمل حساب من موقع التسجيل. القائمة للقراءة والتصحيح — الحساب
| بينشأ من برّه، واللوحة بتعدّل بيانات التواصل وبتحذف لا أكثر.
|
| الباك إند بيدعم فلترين متداخلين: status و verified. ما عرضنا إلا
| status، لأن verifyEmail بتكتب status='verified' و email_verified_at
| في نفس التحديث — فالفلترين بيرجّعوا نفس الصفوف حرفياً، وخانتان
| بنفس النتيجة بتربك أكثر مما بتساعد.
|
*/

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'pending_verification', label: 'Awaiting verification' },
  { value: 'verified', label: 'Verified' },
] as const

const PER_PAGE = 20

export default function RegistrationsPage() {
  const queryClient = useQueryClient()

  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)

  const [editing, setEditing] = useState<number | null>(null)
  const [confirmDelete, setConfirmDelete] = useState<Registration | null>(null)
  const [banner, setBanner] = useState<{ tone: 'ok' | 'bad'; text: string } | null>(null)

  const debouncedSearch = useDebounced(search)

  const query = useQuery({
    queryKey: ['registrations', { search: debouncedSearch, status, page }],
    queryFn: () =>
      listRegistrations({
        search: debouncedSearch || undefined,
        status: status || undefined,
        page,
        per_page: PER_PAGE,
      }),
  })

  const remove = useMutation({
    mutationFn: deleteRegistration,
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'Client removed from the list.' })
      setConfirmDelete(null)
      void queryClient.invalidateQueries({ queryKey: ['registrations'] })
    },
    onError: (err) => {
      setBanner({ tone: 'bad', text: errorMessage(err) })
      setConfirmDelete(null)
    },
  })

  const filtered = search !== '' || status !== ''

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-6">
        <h1 className="text-3xl text-charcoal">Registrations</h1>
        <p className="mt-1.5 text-sm text-muted">
          Everyone who created an account on the signup site.
        </p>
      </header>

      {/* ---------------------------------------------- toolbar */}
      <div className="mb-5 flex flex-wrap items-center gap-3">
        <div className="min-w-[240px] flex-1">
          <Input
            placeholder="Search name, email or phone…"
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
          />
        </div>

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
                  : 'border-line bg-surface text-muted hover:bg-sand/50'
              }`}
            >
              {filter.label}
            </button>
          ))}
        </div>
      </div>

      {banner && (
        <div
          role="status"
          className={`mb-5 flex items-start justify-between gap-4 rounded-lg border px-4 py-3 text-sm ${
            banner.tone === 'ok'
              ? 'border-success/25 bg-success/10 text-success'
              : 'border-danger/25 bg-danger/10 text-danger'
          }`}
        >
          <span>{banner.text}</span>
          <button onClick={() => setBanner(null)} className="shrink-0 opacity-60 hover:opacity-100">
            Dismiss
          </button>
        </div>
      )}

      {/* ---------------------------------------------- table */}
      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton cols={6} />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.items.length === 0 ? (
          <EmptyState
            title={filtered ? 'Nothing matches' : 'No one has signed up yet'}
            hint={
              filtered
                ? 'Try a different search or clear the filter.'
                : 'Accounts created on the signup site appear here.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[940px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Client</th>
                  <th className="px-6 py-3 font-normal">Customer</th>
                  <th className="px-6 py-3 font-normal">Phone</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 font-normal whitespace-nowrap">Signed up</th>
                  <th className="px-6 py-3 text-right font-normal">Actions</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((registration) => (
                  <Row
                    key={registration.id}
                    registration={registration}
                    onEdit={() => setEditing(registration.id)}
                    onDelete={() => setConfirmDelete(registration)}
                  />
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

      {/* ---------------------------------------------- dialogs */}
      {editing !== null && (
        <RegistrationEditor registrationId={editing} onClose={() => setEditing(null)} />
      )}

      {confirmDelete && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-charcoal/30 px-4 backdrop-blur-[2px]">
          <Card className="w-full max-w-md p-7">
            <h2 className="font-display text-xl text-charcoal">Remove “{confirmDelete.name}”?</h2>

            {/*
              كان حذف ناعم، وصار نهائي بعد ما انشال SoftDeletes من
              موديل RegistrationUser. وكل الجداول المرتبطة عليها
              ON DELETE RESTRICT، فالحذف بينرفض من قاعدة البيانات لأي
              عميل إله طلب أو اشتراك أو فاتورة أو عرض سعر.
            */}
            <p className="mt-2.5 text-sm text-muted">
              This deletes the record permanently — there is no undo. It only goes through for
              clients with no orders, subscriptions, invoices or quotes; the database blocks the
              rest.
            </p>

            <div className="mt-7 flex justify-end gap-3">
              <Button variant="secondary" onClick={() => setConfirmDelete(null)}>
                Cancel
              </Button>
              <Button
                loading={remove.isPending}
                onClick={() => remove.mutate(confirmDelete.id)}
                className="bg-danger hover:bg-danger/90"
              >
                Remove client
              </Button>
            </div>
          </Card>
        </div>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Row({
  registration,
  onEdit,
  onDelete,
}: {
  registration: Registration
  onEdit: () => void
  onDelete: () => void
}) {
  return (
    <tr className="align-top hover:bg-sand/20">
      <td className="px-6 py-4">
        <div className="flex items-start gap-3">
          <Monogram name={registration.name} id={registration.id} />

          <div className="min-w-0">
            <p className="truncate text-charcoal">{registration.name}</p>

            <a
              href={`mailto:${registration.email}`}
              className="mt-0.5 flex items-center gap-1.5 text-xs text-muted underline-offset-4 hover:text-charcoal hover:underline"
            >
              <MailIcon className="size-3 shrink-0" />
              <span className="truncate">{registration.email}</span>
            </a>
          </div>
        </div>
      </td>

      {/*
        الصالون هو الكيان اللي بيهمّ فعلياً في هاي اللوحة — العميل
        مجرد الشخص اللي سجّله. العنوان تحته بخط أصغر لأنه مساند.
      */}
      <td className="max-w-[220px] px-6 py-4">
        <p className="truncate text-charcoal" title={registration.business_name ?? undefined}>
          {registration.business_name || <span className="text-greige">—</span>}
        </p>

        {registration.address && (
          <p className="mt-0.5 flex items-start gap-1.5 text-xs text-muted">
            <PinIcon className="mt-px size-3 shrink-0" />
            <span className="truncate" title={registration.address}>
              {registration.address}
            </span>
          </p>
        )}
      </td>

      <td className="px-6 py-4">
        {registration.phone ? (
          /* dir="ltr" عشان الأرقام اللي ببلّش بـ+ ما تنقلب في RTL */
          <span dir="ltr" className="text-charcoal tabular-nums">
            {registration.phone}
          </span>
        ) : (
          <span className="text-greige">—</span>
        )}
      </td>

      <td className="px-6 py-4">
        <StatusPill status={registration.status} />

        {registration.email_verified_at && (
          <p className="mt-1 text-[11px] font-medium text-greige">
            {formatDate(registration.email_verified_at)}
          </p>
        )}
      </td>

      <td className="px-6 py-4">
        {/*
          المسافة الزمنية أسرع للمسح البصري، والتاريخ الكامل في title
          لما يلزم الدقة.
        */}
        <span
          className="whitespace-nowrap text-charcoal"
          title={formatDateTime(registration.created_at)}
        >
          {relativeTime(registration.created_at)}
        </span>
      </td>

      <td className="px-6 py-4">
        <div className="flex justify-end gap-2">
          <Button variant="secondary" onClick={onEdit}>
            Edit
          </Button>
          <Button variant="ghost" onClick={onDelete}>
            Delete
          </Button>
        </div>
      </td>
    </tr>
  )
}

/*
| حرف أول من الاسم في دائرة. اللون مشتق من المعرّف، فبيضل ثابت لنفس
| العميل عبر الصفحات — بيساعد على التعرّف بالمسح السريع بلا صور.
*/
const MONOGRAM_TONES = [
  'bg-mocha/15 text-mocha-dark',
  'bg-success/15 text-success',
  'bg-warning/15 text-warning',
  'bg-taupe/35 text-muted',
] as const

function Monogram({ name, id }: { name: string; id: number }) {
  const initials = name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0] ?? '')
    .join('')
    .toUpperCase()

  const tone = MONOGRAM_TONES[id % MONOGRAM_TONES.length]

  return (
    <span
      aria-hidden
      className={`flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-medium ${tone}`}
    >
      {initials || '?'}
    </span>
  )
}
