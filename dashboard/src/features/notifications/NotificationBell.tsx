import { useEffect, useRef, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router-dom'
import { BellIcon } from '@/components/icons'
import { relativeTime } from '@/lib/date'
import { getUnreadCount, listNotifications, markAllAsRead, markAsRead } from './api'
import { routeForNotification, toneFor } from './meta'

/*
|--------------------------------------------------------------------------
| Notification Bell
|--------------------------------------------------------------------------
|
| العدّاد بيتحدّث كل دقيقة عبر refetchInterval. النقطة رخيصة (COUNT
| مفلتر على admin_user_id و read_at IS NULL) فالاستطلاع مقبول هون،
| وما في بث لحظي في الباك إند نبني عليه.
|
| القائمة نفسها ما بتتحمّل إلا لما يُفتح الجرس — ما في داعي نجيب
| عشرين صف كل دقيقة عشان نعرض رقم.
|
*/

const POLL_MS = 60_000
const PREVIEW_COUNT = 6

export function NotificationBell() {
  const queryClient = useQueryClient()
  const navigate = useNavigate()

  const [open, setOpen] = useState(false)
  const containerRef = useRef<HTMLDivElement>(null)

  const unread = useQuery({
    queryKey: ['notifications-unread'],
    queryFn: getUnreadCount,
    refetchInterval: POLL_MS,
    /* رجوع المستخدم للتبويب لحظة مناسبة للتحديث بلا انتظار الدورة */
    refetchOnWindowFocus: true,
  })

  const list = useQuery({
    queryKey: ['notifications', { status: '', page: 1, preview: true }],
    queryFn: () => listNotifications({ page: 1, per_page: PREVIEW_COUNT }),
    enabled: open,
  })

  function refresh() {
    void queryClient.invalidateQueries({ queryKey: ['notifications'] })
    void queryClient.invalidateQueries({ queryKey: ['notifications-unread'] })
  }

  const readOne = useMutation({ mutationFn: markAsRead, onSuccess: refresh })
  const readAll = useMutation({ mutationFn: markAllAsRead, onSuccess: refresh })

  /* الضغط برّا أو Escape بيسكّر — سلوك متوقّع لأي قائمة منسدلة */
  useEffect(() => {
    if (!open) return

    function onPointerDown(event: MouseEvent) {
      if (!containerRef.current?.contains(event.target as Node)) setOpen(false)
    }

    function onKeyDown(event: KeyboardEvent) {
      if (event.key === 'Escape') setOpen(false)
    }

    document.addEventListener('mousedown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)

    return () => {
      document.removeEventListener('mousedown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
    }
  }, [open])

  const count = unread.data ?? 0

  return (
    <div ref={containerRef} className="relative">
      <button
        type="button"
        onClick={() => setOpen((value) => !value)}
        aria-expanded={open}
        aria-label={count > 0 ? `Notifications, ${count} unread` : 'Notifications'}
        className="relative rounded-md p-2 text-muted transition-colors hover:bg-sand/60 hover:text-charcoal"
      >
        <BellIcon className="size-5" />

        {count > 0 && (
          <span className="absolute top-0.5 right-0.5 flex min-w-[17px] items-center justify-center rounded-full bg-mocha px-1 text-[10px] leading-[17px] font-medium text-white tabular-nums">
            {count > 99 ? '99+' : count}
          </span>
        )}
      </button>

      {open && (
        /*
          max-w محسوبة من عرض الشاشة عشان القائمة ما تطلع برّا الحافة
          على الهاتف — الجرس قريب من الطرف الأيمن هناك.
        */
        <div className="absolute right-0 z-30 mt-2 w-[330px] max-w-[calc(100vw_-_2rem)] overflow-hidden rounded-[var(--radius-card)] border border-line bg-surface shadow-[0_18px_44px_-24px_rgba(60,48,38,0.55)]">
          <div className="flex items-center justify-between gap-3 border-b border-line px-4 py-2.5">
            <span className="text-[11px] font-medium tracking-[0.16em] text-muted uppercase">
              Notifications
            </span>

            {count > 0 && (
              <button
                type="button"
                onClick={() => readAll.mutate()}
                disabled={readAll.isPending}
                className="text-xs text-muted underline underline-offset-4 hover:text-charcoal disabled:opacity-50"
              >
                Mark all read
              </button>
            )}
          </div>

          <div className="max-h-[340px] overflow-y-auto">
            {list.isPending ? (
              <p className="px-4 py-8 text-center text-xs text-greige">Loading…</p>
            ) : list.isError ? (
              <p className="px-4 py-8 text-center text-xs text-danger">Could not load.</p>
            ) : list.data.items.length === 0 ? (
              <p className="px-4 py-8 text-center text-xs text-greige">Nothing yet.</p>
            ) : (
              <ul className="divide-y divide-line">
                {list.data.items.map((notification) => {
                  const tone = toneFor(notification.type)

                  return (
                    <li key={notification.id}>
                      <button
                        type="button"
                        onClick={() => {
                          if (!notification.is_read) readOne.mutate(notification.id)
                          setOpen(false)

                          const route = routeForNotification(notification)
                          if (route) navigate(route)
                        }}
                        className="flex w-full items-start gap-2.5 px-4 py-3 text-left transition-colors hover:bg-sand/25"
                      >
                        <span
                          aria-hidden
                          className={`mt-1.5 size-1.5 shrink-0 rounded-full ${
                            notification.is_read ? 'bg-transparent' : tone.dot
                          }`}
                        />

                        <span className="min-w-0 flex-1">
                          <span
                            className={`block truncate text-sm ${
                              notification.is_read ? 'text-muted' : 'text-charcoal'
                            }`}
                          >
                            {notification.title}
                          </span>
                          <span className="mt-0.5 block line-clamp-2 text-xs text-muted">
                            {notification.message}
                          </span>
                          <span className="mt-1 block text-[11px] font-medium text-greige">
                            {relativeTime(notification.created_at)}
                          </span>
                        </span>
                      </button>
                    </li>
                  )
                })}
              </ul>
            )}
          </div>

          <button
            type="button"
            onClick={() => {
              setOpen(false)
              navigate('/notifications')
            }}
            className="block w-full border-t border-line px-4 py-2.5 text-center text-xs text-muted transition-colors hover:bg-sand/40 hover:text-charcoal"
          >
            See all notifications
          </button>
        </div>
      )}
    </div>
  )
}
