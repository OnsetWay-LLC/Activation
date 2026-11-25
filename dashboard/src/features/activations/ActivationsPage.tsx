import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import {
  Button,
  Card,
  EmptyState,
  ErrorState,
  Input,
  StatusPill,
  TableSkeleton,
} from '@/components/ui'
import { errorMessage } from '@/lib/api'
import {
  generateActivation,
  listActivations,
  resendActivation,
  retryActivation,
  sendActivation,
} from './api'
import type { ActivationRow } from './types'

const STATUS_FILTERS = [
  { value: '', label: 'All' },
  { value: 'not_generated', label: 'Not generated' },
  { value: 'pending', label: 'Link active' },
  { value: 'expired', label: 'Expired' },
  { value: 'processing', label: 'Provisioning' },
  { value: 'completed', label: 'Activated' },
  { value: 'failed', label: 'Failed' },
] as const

function formatDate(value: string | null): string {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return date.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' })
}

export default function ActivationsPage() {
  const queryClient = useQueryClient()

  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [page, setPage] = useState(1)

  /* آخر رابط مولّد — منعرضه مرة وحدة عشان الأدمن ينسخه */
  const [freshLink, setFreshLink] = useState<{ id: number; url: string } | null>(null)
  const [banner, setBanner] = useState<{ tone: 'ok' | 'bad'; text: string } | null>(null)

  const query = useQuery({
    queryKey: ['activations', { search, status, page }],
    queryFn: () =>
      listActivations({
        search: search || undefined,
        status: status || undefined,
        page,
        per_page: 15,
      }),
  })

  function refresh() {
    void queryClient.invalidateQueries({ queryKey: ['activations'] })
  }

  const generate = useMutation({
    mutationFn: generateActivation,
    onSuccess: (result, subscriptionId) => {
      setFreshLink({ id: subscriptionId, url: result.activation_url })
      setBanner({ tone: 'ok', text: 'Activation link generated.' })
      refresh()
    },
    onError: (err) => setBanner({ tone: 'bad', text: errorMessage(err) }),
  })

  const send = useMutation({
    mutationFn: sendActivation,
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'Activation email sent to the client.' })
      refresh()
    },
    onError: (err) => setBanner({ tone: 'bad', text: errorMessage(err) }),
  })

  /*
  | الباك إند بيحسب can_generate و can_send فقط. إعادة الإرسال
  | وإعادة المحاولة ما إلهم رايات في الـResource، فمنشتقّهم من نفس
  | الشروط الموجودة في ActivationService:
  |
  |   resend  الاشتراك بانتظار التفعيل + في رابط مولّد + حالته
  |           pending أو expired (بتولّد توكن جديد قبل ما تبعت)
  |   retry   الاشتراك بانتظار التفعيل + حالة التفعيل failed
  |
  | الباك إند بيضل هو اللي بيفرض (409/429) — الاشتقاق هون بس عشان
  | ما نعرض زر بيفشل.
  */
  const resend = useMutation({
    mutationFn: resendActivation,
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'A fresh link was generated and emailed. The old one no longer works.' })
      refresh()
    },
    onError: (err) => setBanner({ tone: 'bad', text: errorMessage(err) }),
  })

  const retry = useMutation({
    mutationFn: retryActivation,
    onSuccess: () => {
      setBanner({ tone: 'ok', text: 'Provisioning restarted. The status updates as it runs.' })
      refresh()
    },
    onError: (err) => setBanner({ tone: 'bad', text: errorMessage(err) }),
  })

  const busyId = generate.isPending
    ? generate.variables
    : send.isPending
      ? send.variables
      : undefined

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-7">
        <h1 className="text-3xl text-charcoal">Activations</h1>
        <p className="mt-1.5 text-sm text-muted">
          Generate and send activation links for paid subscriptions.
        </p>
      </header>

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

      {freshLink && (
        <Card className="mb-5 p-4">
          <p className="mb-2 text-xs tracking-wide text-muted uppercase">
            Activation link — subscription #{freshLink.id}
          </p>
          <div className="flex flex-wrap items-center gap-3">
            <code className="min-w-0 flex-1 truncate rounded bg-ivory px-3 py-2 text-xs text-charcoal">
              {freshLink.url}
            </code>
            <Button
              variant="secondary"
              onClick={() => void navigator.clipboard?.writeText(freshLink.url)}
            >
              Copy
            </Button>
            <Button variant="ghost" onClick={() => setFreshLink(null)}>
              Hide
            </Button>
          </div>
          <p className="mt-2.5 text-xs text-greige">
            Shown once. Sending the email delivers this same link to the client.
          </p>
        </Card>
      )}

      <div className="mb-5 flex flex-wrap items-center gap-3">
        <div className="min-w-[240px] flex-1">
          <Input
            placeholder="Search client name, email or phone…"
            value={search}
            onChange={(e) => {
              setSearch(e.target.value)
              setPage(1)
            }}
          />
        </div>

        <div className="flex flex-wrap gap-1.5">
          {STATUS_FILTERS.map((f) => (
            <button
              key={f.value}
              onClick={() => {
                setStatus(f.value)
                setPage(1)
              }}
              className={`rounded-full border px-3 py-1.5 text-xs transition-colors ${
                status === f.value
                  ? 'border-charcoal bg-charcoal text-ivory'
                  : 'border-line bg-surface text-muted hover:bg-sand/50'
              }`}
            >
              {f.label}
            </button>
          ))}
        </div>
      </div>

      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.items.length === 0 ? (
          <EmptyState
            title="No activations found"
            hint={
              search || status
                ? 'Try clearing the filters.'
                : 'Subscriptions appear here once a payment is verified.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[820px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">Client</th>
                  <th className="px-6 py-3 font-normal">Plan</th>
                  <th className="px-6 py-3 font-normal">Status</th>
                  <th className="px-6 py-3 font-normal">Expires</th>
                  <th className="px-6 py-3 text-right font-normal">Actions</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((row) => (
                  <Row
                    key={row.subscription_id}
                    row={row}
                    busy={busyId === row.subscription_id}
                    onGenerate={() => generate.mutate(row.subscription_id)}
                    onSend={() => send.mutate(row.subscription_id)}
                    onResend={() => resend.mutate(row.subscription_id)}
                    onRetry={() => retry.mutate(row.subscription_id)}
                  />
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {query.data && query.data.lastPage > 1 && (
        <div className="mt-5 flex items-center justify-between text-sm text-muted">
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
    </div>
  )
}

function Row({
  row,
  busy,
  onGenerate,
  onSend,
  onResend,
  onRetry,
}: {
  row: ActivationRow
  busy: boolean
  onGenerate: () => void
  onSend: () => void
  onResend: () => void
  onRetry: () => void
}) {
  const failed = row.activation.status === 'failed'

  const waiting = row.subscription.status === 'pending_activation'

  /*
    إعادة الإرسال منطقية بس لو في رابط أصلاً وانبعت مرة — وكمان لو
    انتهت صلاحيته، لأن resend بتولّد توكن جديد بينما send بترفض
    المنتهي بـ409.
  */
  const canResend =
    waiting &&
    row.activation.id !== null &&
    (row.activation.status === 'expired' ||
      (row.activation.status === 'pending' && row.activation.sent_at !== null))

  const canRetry = waiting && failed

  return (
    <tr className="align-top hover:bg-sand/20">
      <td className="px-6 py-4">
        <div className="text-charcoal">{row.client.name ?? '—'}</div>
        <div className="mt-0.5 text-xs text-muted">{row.client.email ?? '—'}</div>
      </td>

      <td className="px-6 py-4">
        <div className="text-charcoal">{row.plan.name ?? '—'}</div>
        <div className="mt-0.5 text-xs text-muted capitalize">
          {row.subscription.billing_period ?? '—'}
        </div>
      </td>

      <td className="px-6 py-4">
        <StatusPill status={row.activation.status} />
        {failed && row.activation.failure_reason && (
          <p
            className="mt-1.5 max-w-[240px] truncate text-xs text-danger"
            title={row.activation.failure_reason}
          >
            {row.activation.failure_reason}
          </p>
        )}
      </td>

      <td className="px-6 py-4 text-muted">{formatDate(row.activation.expires_at)}</td>

      <td className="px-6 py-4">
        <div className="flex justify-end gap-2">
          {/*
            can_generate / can_send بتيجي محسوبة من الباك إند — ما منعيد
            اشتقاقها هون، فأي تغيير بقواعد العمل بيسري بلا تعديل واجهة.
          */}
          {row.actions.can_generate && (
            <Button variant="secondary" loading={busy} onClick={onGenerate}>
              {row.activation.id ? 'Regenerate' : 'Generate'}
            </Button>
          )}

          {row.actions.can_send && !canResend && (
            <Button loading={busy} onClick={onSend}>
              Send email
            </Button>
          )}

          {/*
            لما يكون الرابط مبعوت أو منتهي، "إعادة إرسال" هي الفعل
            الصحيح مش "إرسال" — بتولّد توكن جديد قبل ما تبعت.
          */}
          {canResend && (
            <Button loading={busy} onClick={onResend} title="Generates a new link and emails it">
              Resend link
            </Button>
          )}

          {canRetry && (
            <Button loading={busy} onClick={onRetry} title="Runs the provisioning again">
              Retry setup
            </Button>
          )}

          {!row.actions.can_generate && !row.actions.can_send && !canResend && !canRetry && (
            <span className="py-2 text-xs text-greige">No action available</span>
          )}
        </div>
      </td>
    </tr>
  )
}
