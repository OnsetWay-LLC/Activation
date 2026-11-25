import { Link } from 'react-router-dom'
import { Card } from '@/components/ui'
import { BrandMark } from '@/components/BrandMark'
import { useAuth } from './AuthContext'

/*
| بيعرض ما يرجّعه GET /api/admin/auth/me — ولا حقل زيادة.
| لو انضاف حقل للـ AdminResource، منضيفه هون بوعي مش بتخمين.
*/

function formatDateTime(value: string | null): string {
  if (!value) return 'Never'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return date.toLocaleString(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

/* role_key → تسمية مقروءة. القيمة الخام بتظهر لو الدور مش معروف. */
const ROLE_LABELS: Record<string, string> = {
  super_admin: 'Super admin',
  admin: 'Admin',
  staff: 'Staff',
  support: 'Support',
}

export default function ProfilePage() {
  const { user, isSuperAdmin } = useAuth()

  if (!user) return null

  const rows: Array<{ label: string; value: string }> = [
    { label: 'Name', value: user.name },
    { label: 'Email', value: user.email },
    {
      label: 'Role',
      value: user.role_name ? (ROLE_LABELS[user.role_name] ?? user.role_name) : '—',
    },
    { label: 'Status', value: user.status },
    { label: 'Last sign in', value: formatDateTime(user.last_login_at) },
  ]

  return (
    <div className="mx-auto max-w-xl px-6 py-9">
      <header className="mb-7">
        <h1 className="text-3xl text-charcoal">Your account</h1>
        <p className="mt-1.5 text-sm text-muted">Details from your admin profile.</p>
      </header>

      <Card className="overflow-hidden">
        <div className="flex items-center gap-4 border-b border-line bg-sand/25 px-7 py-6">
          <BrandMark className="size-11 shrink-0 text-charcoal" />
          <div className="min-w-0">
            <div className="truncate font-display text-xl text-charcoal">{user.name}</div>
            <div className="truncate text-sm text-muted">{user.email}</div>
          </div>
          {isSuperAdmin && (
            <span className="ml-auto shrink-0 rounded-full border border-taupe/50 bg-sand px-3 py-1 text-[11px] whitespace-nowrap text-charcoal">
              Super admin
            </span>
          )}
        </div>

        <dl className="divide-y divide-line">
          {rows.map((row) => (
            <div key={row.label} className="flex items-baseline gap-4 px-7 py-4">
              <dt className="w-32 shrink-0 text-[11px] tracking-[0.15em] text-greige uppercase">
                {row.label}
              </dt>
              <dd className="min-w-0 flex-1 text-sm break-words text-charcoal capitalize">
                {row.value}
              </dd>
            </div>
          ))}
        </dl>

        <div className="border-t border-line bg-sand/25 px-7 py-5">
          <Link
            to="/change-password"
            className="text-sm text-charcoal underline underline-offset-4 transition-colors hover:text-muted"
          >
            Change password
          </Link>
        </div>
      </Card>
    </div>
  )
}
