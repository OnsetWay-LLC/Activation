import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { Button, Card, EmptyState, ErrorState, TableSkeleton } from '@/components/ui'
import { errorMessage } from '@/lib/api'
import { formatDateTime, relativeTime } from '@/lib/date'
import {
  listNotifications,
  markAllAsRead,
  markAsRead,
  type AdminNotification,
} from './api'
import { routeForNotification, toneFor } from './meta'

/*
|--------------------------------------------------------------------------
| Notifications
|--------------------------------------------------------------------------
|
| قائمة الإشعارات الكاملة. الجرس في الترويسة بيعرض آخر خمسة فقط،
| وهاي الشاشة للباقي وللأرشيف.
|
| الإشعارات بتتكتب من AdminNotificationService::notifyPermission، وهو
| بيوزّعها على كل أدمن عنده notifications.view + الصلاحية المعنية.
| يعني القائمة شخصية: الكنترولر بيفلتر على admin_user_id، فما في
| إشعار "عام" يشوفه الكل بنفس الصف.
|
*/

const TABS = [
  { value: '', label: 'All' },
  { value: 'unread', label: 'Unread' },
  { value: 'read', label: 'Read' },
] as const

export default function NotificationsPage() {
  const queryClient = useQueryClient()
  const navigate = useNavigate()

  const [status, setStatus] = useState<'' | 'unread' | 'read'>('')
  const [page, setPage] = useState(1)
  const [banner, setBanner] = useState<string | null>(null)

  const query = useQuery({
    queryKey: ['notifications', { status, page }],
    queryFn: () => listNotifications({ status: status || undefined, page, per_page: 20 }),
  })

  function refresh() {
    void queryClient.invalidateQueries({ queryKey: ['notifications'] })
    void queryClient.invalidateQueries({ queryKey: ['notifications-unread'] })
  }

  const readOne = useMutation({
    mutationFn: markAsRead,
    onSuccess: refresh,
  })

  const readAll = useMutation({
    mutationFn: markAllAsRead,
    onSuccess: (count) => {
      setBanner(
        count === 0 ? 'Nothing was unread.' : `${count} notification${count === 1 ? '' : 's'} marked as read.`,
      )
      refresh()
    },
    onError: (err) => setBanner(errorMessage(err)),
  })

  /*
  | الضغط على إشعار بيعلّمه مقروء وبيوديك للشاشة المعنية. ما في نقطة
  | في الباك إند بتربط الإشعار بصفّه، فالتوجيه مشتقّ من entity_type
  | — وأسوأ حالة إنه يوديك لقائمة القسم بدل الصف نفسه.
  */
  function open(notification: AdminNotification) {
    if (!notification.is_read) readOne.mutate(notification.id)

    const route = routeForNotification(notification)
    if (route) navigate(route)
  }

  return (
    <div className="mx-auto max-w-[860px] px-6 py-9">
      <header className="mb-5 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl text-charcoal">Notifications</h1>
          <p className="mt-1 text-sm text-muted">What happened while you were away.</p>
        </div>

        <Button
          variant="secondary"
          loading={readAll.isPending}
          onClick={() => {
            setBanner(null)
            readAll.mutate()
          }}
        >
          Mark all as read
        </Button>
      </header>

      <div className="mb-5 flex flex-wrap gap-1.5">
        {TABS.map((tab) => (
          <button
            key={tab.value}
            type="button"
            onClick={() => {
              setStatus(tab.value)
              setPage(1)
            }}
            aria-pressed={status === tab.value}
            className={`rounded-full border px-3.5 py-1.5 text-xs transition-colors ${
              status === tab.value
                ? 'border-charcoal bg-charcoal text-ivory'
                : 'border-line bg-surface text-muted hover:bg-sand/50 hover:text-charcoal'
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {banner && (
        <div
          role="status"
          className="mb-5 flex items-start justify-between gap-4 rounded-lg border border-success/25 bg-success/10 px-4 py-2.5 text-sm text-success"
        >
          <span>{banner}</span>
          <button onClick={() => setBanner(null)} className="shrink-0 opacity-60 hover:opacity-100">
            Dismiss
          </button>
        </div>
      )}

      <Card className="overflow-hidden">
        {query.isPending ? (
          <TableSkeleton cols={2} />
        ) : query.isError ? (
          <ErrorState message={errorMessage(query.error)} onRetry={() => void query.refetch()} />
        ) : query.data.items.length === 0 ? (
          <EmptyState
            title={status === 'unread' ? 'Nothing unread' : 'Nothing here yet'}
            hint="You are notified when a client asks for a quote or a customer finishes setting up."
          />
        ) : (
          <ul className="divide-y divide-line">
            {query.data.items.map((notification) => (
              <NotificationRow
                key={notification.id}
                notification={notification}
                onOpen={() => open(notification)}
              />
            ))}
          </ul>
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
    </div>
  )
}

/* ------------------------------------------------------------------ */

function NotificationRow({
  notification,
  onOpen,
}: {
  notification: AdminNotification
  onOpen: () => void
}) {
  const tone = toneFor(notification.type)

  return (
    <li>
      <button
        type="button"
        onClick={onOpen}
        className="flex w-full items-start gap-3.5 px-5 py-4 text-left transition-colors hover:bg-sand/25"
      >
        {/*
          نقطة غير مقروء بدل خلفية ملوّنة للصف كله — الصف الملوّن
          بيتنافس مع شارات الحالة داخله.
        */}
        <span
          aria-hidden
          className={`mt-1.5 size-2 shrink-0 rounded-full ${
            notification.is_read ? 'bg-transparent' : tone.dot
          }`}
        />

        <span className="min-w-0 flex-1">
          <span className="flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
            <span className={notification.is_read ? 'text-muted' : 'text-charcoal'}>
              {notification.title}
            </span>

            <span
              className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-medium whitespace-nowrap ${tone.chip}`}
            >
              {tone.label}
            </span>
          </span>

          <span className="mt-1 block text-sm text-muted">{notification.message}</span>

          <span className="mt-1.5 flex flex-wrap items-center gap-x-2.5 text-[11px] font-medium text-greige">
            <span title={formatDateTime(notification.created_at)}>
              {relativeTime(notification.created_at)}
            </span>

            {notification.entity_type && (
              <>
                <span aria-hidden>·</span>
                <span>
                  {notification.entity_type.replace(/_/g, ' ')}
                  {notification.entity_id ? ` #${notification.entity_id}` : ''}
                </span>
              </>
            )}

            {notification.is_read && notification.read_at && (
              <>
                <span aria-hidden>·</span>
                <span>read {relativeTime(notification.read_at)}</span>
              </>
            )}
          </span>
        </span>
      </button>
    </li>
  )
}
