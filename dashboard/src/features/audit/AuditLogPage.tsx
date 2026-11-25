import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Button, Card, EmptyState, ErrorState, Input, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime, relativeTime } from '@/lib/date'
import { useDebounced } from '@/lib/useDebounced'
import { listAdmins } from '@/features/admins/api'
import { listAuditLogs } from './api'
import { ChangeDiff } from './ChangeDiff'
import { ACTION_KEYS, actionTone, actionVerb, ENTITY_TYPES, humanize, splitAction } from './actionMeta'
import type { AuditLog } from './types'

/*
|--------------------------------------------------------------------------
| Audit Log
|--------------------------------------------------------------------------
|
| سجل قراءة فقط — ما في إنشاء ولا تعديل ولا حذف في الباك إند، وهاد
| المقصود من سجل تدقيق.
|
| كل صف بيتوسّع في مكانه بدل نافذة منفصلة. السبب إن مراجعة التدقيق
| بتكون بتتبّع سلسلة أحداث، والنافذة بتقطع التسلسل كل مرة. وكمان
| القائمة أصلاً بترجّع old_values و new_values كاملة — نفس اللي
| بترجّعه نقطة show بالضبط — فالتوسيع فوري بلا أي طلب إضافي.
|
*/

const PER_PAGE = 20

export default function AuditLogPage() {
  const [search, setSearch] = useState('')
  const [actionKey, setActionKey] = useState('')
  const [entityType, setEntityType] = useState('')
  const [adminId, setAdminId] = useState('')
  const [fromDate, setFromDate] = useState('')
  const [toDate, setToDate] = useState('')
  const [page, setPage] = useState(1)

  const [expanded, setExpanded] = useState<number | null>(null)

  const debouncedSearch = useDebounced(search)

  const query = useQuery({
    queryKey: [
      'audit-logs',
      { debouncedSearch, actionKey, entityType, adminId, fromDate, toDate, page },
    ],
    queryFn: () =>
      listAuditLogs({
        search: debouncedSearch || undefined,
        action_key: actionKey || undefined,
        entity_type: entityType || undefined,
        admin_user_id: adminId ? Number(adminId) : undefined,
        from_date: fromDate || undefined,
        to_date: toDate || undefined,
        page,
        per_page: PER_PAGE,
      }),
  })

  /*
  | قائمة الأدمن لفلتر الفاعل. النقطة محصورة بالسوبر أدمن، فأي أدمن
  | تاني عنده audit-logs.view رح ياخد 403 — منخفي الفلتر بدل ما
  | نعرضله خطأ على إشي ما طلبه.
  */
  const adminsQuery = useQuery({
    queryKey: ['admins'],
    queryFn: listAdmins,
    retry: false,
    staleTime: 5 * 60_000,
  })

  function change<T>(setter: (value: T) => void) {
    return (value: T) => {
      setter(value)
      setPage(1)
      setExpanded(null)
    }
  }

  const filtered =
    search !== '' ||
    actionKey !== '' ||
    entityType !== '' ||
    adminId !== '' ||
    fromDate !== '' ||
    toDate !== ''

  return (
    <div className="mx-auto max-w-[1180px] px-6 py-9">
      <header className="mb-5">
        <h1 className="text-3xl text-charcoal">Audit log</h1>
        <p className="mt-1 text-sm text-muted">
          Every change an admin made, and what the values were before it.
        </p>
      </header>

      {/* ---------------------------------------------- filters */}
      <div className="mb-5 space-y-3">
        <div className="flex flex-wrap items-center gap-3">
          <div className="min-w-[240px] flex-1">
            <Input
              placeholder="Search action, entity, admin or IP…"
              value={search}
              onChange={(e) => change(setSearch)(e.target.value)}
            />
          </div>

          <DateField label="From" value={fromDate} onChange={change(setFromDate)} max={toDate} />
          <DateField label="To" value={toDate} onChange={change(setToDate)} min={fromDate} />
        </div>

        <div className="flex flex-wrap items-center gap-3">
          <Select
            label="Action"
            value={actionKey}
            onChange={change(setActionKey)}
            options={ACTION_KEYS.map((key) => ({ value: key, label: key }))}
          />

          <Select
            label="Entity"
            value={entityType}
            onChange={change(setEntityType)}
            options={ENTITY_TYPES.map((type) => ({ value: type, label: humanize(type) }))}
          />

          {adminsQuery.isSuccess && (
            <Select
              label="Admin"
              value={adminId}
              onChange={change(setAdminId)}
              options={adminsQuery.data.map((admin) => ({
                value: String(admin.id),
                label: admin.name,
              }))}
            />
          )}

          {filtered && (
            <button
              type="button"
              onClick={() => {
                setSearch('')
                setActionKey('')
                setEntityType('')
                setAdminId('')
                setFromDate('')
                setToDate('')
                setPage(1)
                setExpanded(null)
              }}
              className="text-xs text-muted underline underline-offset-4 hover:text-charcoal"
            >
              Clear filters
            </button>
          )}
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
            title={filtered ? 'Nothing matches' : 'Nothing recorded yet'}
            hint={
              filtered
                ? 'Try a wider date range or clear the filters.'
                : 'Admin actions are written here as they happen.'
            }
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[880px] text-left text-sm">
              <thead>
                <tr className="border-b border-line bg-sand/35 text-xs tracking-wide text-muted uppercase">
                  <th className="px-6 py-3 font-normal">When</th>
                  <th className="px-6 py-3 font-normal">Admin</th>
                  <th className="px-6 py-3 font-normal">Action</th>
                  <th className="px-6 py-3 font-normal">Entity</th>
                  <th className="px-6 py-3 text-right font-normal">&nbsp;</th>
                </tr>
              </thead>

              <tbody className="divide-y divide-line">
                {query.data.items.map((log) => (
                  <Row
                    key={log.id}
                    log={log}
                    expanded={expanded === log.id}
                    onToggle={() => setExpanded((current) => (current === log.id ? null : log.id))}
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
            Page {query.data.currentPage} of {query.data.lastPage} · {query.data.total} entries
          </span>

          <div className="flex gap-2">
            <Button
              variant="secondary"
              disabled={page <= 1}
              onClick={() => {
                setPage((p) => Math.max(1, p - 1))
                setExpanded(null)
              }}
            >
              Previous
            </Button>
            <Button
              variant="secondary"
              disabled={page >= query.data.lastPage}
              onClick={() => {
                setPage((p) => p + 1)
                setExpanded(null)
              }}
            >
              Next
            </Button>
          </div>
        </div>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Row({
  log,
  expanded,
  onToggle,
}: {
  log: AuditLog
  expanded: boolean
  onToggle: () => void
}) {
  const { module } = splitAction(log.action_key)

  return (
    <>
      <tr className={`align-top ${expanded ? 'bg-sand/25' : 'hover:bg-sand/20'}`}>
        <td className="px-6 py-3.5">
          <span className="whitespace-nowrap text-charcoal" title={formatDateTime(log.created_at)}>
            {relativeTime(log.created_at)}
          </span>
        </td>

        <td className="px-6 py-3.5">
          {log.admin ? (
            <>
              <p className="text-charcoal">{log.admin.name}</p>
              <p className="mt-0.5 text-xs text-muted">{log.admin.email}</p>
            </>
          ) : (
            /*
              الأوامر المجدولة (انتهاء الاشتراكات، حصاد الروابط) بتكتب
              بلا admin_user_id. "System" أصدق من شرطة فاضية.
            */
            <span className="text-muted italic">System</span>
          )}
        </td>

        <td className="px-6 py-3.5">
          <ActionChip actionKey={log.action_key} />
          <p className="mt-1 text-xs text-muted">{humanize(module)}</p>
        </td>

        <td className="px-6 py-3.5">
          <p className="text-charcoal">{humanize(log.entity.type)}</p>
          {log.entity.id && (
            <p className="mt-0.5 text-xs text-muted tabular-nums">#{log.entity.id}</p>
          )}
        </td>

        <td className="px-6 py-3.5">
          <div className="flex justify-end">
            <Button variant="ghost" onClick={onToggle} aria-expanded={expanded}>
              {expanded ? 'Hide' : 'Details'}
            </Button>
          </div>
        </td>
      </tr>

      {expanded && (
        <tr className="bg-sand/25">
          <td colSpan={5} className="px-6 pt-1 pb-5">
            <ChangeDiff old={log.changes.old_values} next={log.changes.new_values} />

            <dl className="mt-3 flex flex-wrap gap-x-6 gap-y-1 text-[11px] font-medium text-greige">
              <div className="flex gap-1.5">
                <dt>Recorded</dt>
                <dd className="text-muted">{formatDateTime(log.created_at)}</dd>
              </div>

              <div className="flex gap-1.5">
                <dt>IP</dt>
                <dd className="text-muted tabular-nums">{log.request.ip_address ?? '—'}</dd>
              </div>

              {log.request.user_agent && (
                <div className="flex min-w-0 gap-1.5">
                  <dt className="shrink-0">Agent</dt>
                  <dd className="truncate text-muted" title={log.request.user_agent}>
                    {log.request.user_agent}
                  </dd>
                </div>
              )}

              <div className="flex gap-1.5">
                <dt>Entry</dt>
                <dd className="text-muted tabular-nums">#{log.id}</dd>
              </div>
            </dl>
          </td>
        </tr>
      )}
    </>
  )
}

const TONE: Record<string, string> = {
  create: 'border-success/25 bg-success/12 text-success',
  update: 'border-taupe/50 bg-sand text-charcoal',
  destroy: 'border-danger/25 bg-danger/12 text-danger',
  neutral: 'border-line bg-ivory text-muted',
}

function ActionChip({ actionKey }: { actionKey: string }) {
  return (
    <span
      className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs whitespace-nowrap ${
        TONE[actionTone(actionKey)]
      }`}
      title={actionKey}
    >
      {actionVerb(actionKey)}
    </span>
  )
}

function Select({
  label,
  value,
  onChange,
  options,
}: {
  label: string
  value: string
  onChange: (value: string) => void
  options: Array<{ value: string; label: string }>
}) {
  return (
    <label className="flex items-center gap-2 text-xs text-muted">
      {label}
      <select
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="max-w-[190px] rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
      >
        <option value="">Any</option>
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </label>
  )
}

function DateField({
  label,
  value,
  onChange,
  min,
  max,
}: {
  label: string
  value: string
  onChange: (value: string) => void
  min?: string
  max?: string
}) {
  return (
    <label className="flex items-center gap-2 text-xs whitespace-nowrap text-muted">
      {label}
      <input
        type="date"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        min={min || undefined}
        max={max || undefined}
        className="rounded-lg border border-line bg-surface px-2.5 py-1.5 text-xs text-charcoal focus:border-mocha/60 focus:ring-2 focus:ring-mocha/20 focus:outline-none"
      />
    </label>
  )
}
