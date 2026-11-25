import { useEffect, useState, type ComponentType } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router-dom'
import { LogoSphere } from '@/components/LogoSphere'
import { Button } from '@/components/ui'
import {
  BoltIcon,
  BuildingIcon,
  CardIcon,
  CompassIcon,
  ChartIcon,
  CloseIcon,
  FileIcon,
  GaugeIcon,
  ListIcon,
  LogoutIcon,
  MailIcon,
  MenuIcon,
  PanelIcon,
  RepeatIcon,
  ShieldIcon,
  TagIcon,
  UsersGroupIcon,
} from '@/components/icons'
import { ThemeToggle } from '@/components/ThemeToggle'
import { useAuth } from '@/features/auth/AuthContext'
import { NotificationBell } from '@/features/notifications/NotificationBell'

/*
|--------------------------------------------------------------------------
| App Shell
|--------------------------------------------------------------------------
|
| لوحة عائمة على أرضية الصفحة، وجوّاها عمود جانبي وشريط علوي.
|
| ليش انتقلنا عن الشريط العلوي: صاروا خمستعشر قسم. الشريط الأفقي
| كان بيلتفّ لسطرين على الشاشة العريضة، وأي إضافة جديدة بتزيده.
| العمود الجانبي بيكبر عمودياً بلا ما يزاحم شي.
|
| العمود بينطوي لأيقونات فقط (72px) — مفيد للجداول العريضة زي
| سجل التدقيق والمدفوعات. الاختيار محفوظ لأنه تفضيل تخطيط، والمستخدم
| اللي طواه بيتوقّعه مطوي لما يرجع.
|
| تحت lg العمود بيصير درج ينزلق من اليسار فوق المحتوى.
|
*/

type Section = {
  to: string
  label: string
  icon: ComponentType<{ className?: string }>
  ready: boolean
  /** end: يطابق المسار بالضبط بدل ما يطابق أولاده كمان. */
  end?: boolean
}

const SECTIONS: Array<{ title: string | null; items: Section[] }> = [
  {
    title: null,
    items: [
      /* أول بند عن قصد: الأدمن الجديد لازم يلاقي "من وين أبدأ" قبل الأرقام */
      { to: '/start', label: 'Start here', icon: CompassIcon, ready: true },
      { to: '/dashboard', label: 'Overview', icon: GaugeIcon, ready: true },
    ],
  },
  {
    title: 'Revenue',
    items: [
      { to: '/payments', label: 'Payments', icon: CardIcon, ready: true },
      { to: '/subscriptions', label: 'Subscriptions', icon: RepeatIcon, ready: true },
      { to: '/quotes', label: 'Quotes', icon: TagIcon, ready: true },
      { to: '/limit-requests', label: 'Limit requests', icon: UsersGroupIcon, ready: true },
      { to: '/plans', label: 'Plans', icon: ListIcon, ready: true },
    ],
  },
  {
    title: 'Customers',
    items: [
      { to: '/products', label: 'Products', icon: PanelIcon, ready: true },
      { to: '/registrations', label: 'Registrations', icon: UsersGroupIcon, ready: true },
      { to: '/activations', label: 'Activations', icon: BoltIcon, ready: true },
      { to: '/tenants', label: 'Customers', icon: BuildingIcon, ready: true, end: true },
    ],
  },
  {
    title: 'Insight',
    items: [
      { to: '/reports', label: 'Reports', icon: ChartIcon, ready: true },
      { to: '/audit-logs', label: 'Audit log', icon: FileIcon, ready: true },
    ],
  },
  {
    title: 'Admin',
    items: [
      { to: '/admins', label: 'Admins', icon: ShieldIcon, ready: true },
      { to: '/roles', label: 'Roles', icon: ShieldIcon, ready: true },
      { to: '/settings/mail', label: 'Email', icon: MailIcon, ready: true },
      { to: '/settings/payment-accounts', label: 'Payment accounts', icon: CardIcon, ready: true },
    ],
  },
]

const COLLAPSE_KEY = 'onsetway.admin.sidebar'

function readCollapsed(): boolean {
  try {
    return localStorage.getItem(COLLAPSE_KEY) === 'collapsed'
  } catch {
    return false
  }
}

export function AppShell() {
  const { user, logout } = useAuth()
  const location = useLocation()

  const [collapsed, setCollapsed] = useState(readCollapsed)
  const [drawerOpen, setDrawerOpen] = useState(false)

  /* التنقّل بيسكّر الدرج — وإلا بيضل مفتوح فوق الشاشة الجديدة */
  useEffect(() => {
    setDrawerOpen(false)
  }, [location.pathname])

  useEffect(() => {
    try {
      localStorage.setItem(COLLAPSE_KEY, collapsed ? 'collapsed' : 'expanded')
    } catch {
      /* التخزين محجوب — الاختيار لهاي الجلسة فقط */
    }
  }, [collapsed])

  return (
    <div className="min-h-screen bg-page p-0 lg:p-4">
      {/*
        اللوحة: حواف مدوّرة وظل خفيف على أرضية الصفحة. على الهاتف
        بتاخد الشاشة كلها — الحواف المدوّرة هناك بتضيّع مساحة بلا مقابل.
      */}
      <div className="relative flex min-h-screen overflow-hidden bg-surface lg:min-h-[calc(100vh_-_2rem)] lg:rounded-[20px] lg:border lg:border-line lg:shadow-[0_24px_60px_-40px_rgba(31,27,22,0.45)]">
        {/* ---------------------------------------------- sidebar */}
        <Sidebar
          collapsed={collapsed}
          drawerOpen={drawerOpen}
          onCloseDrawer={() => setDrawerOpen(false)}
          onLogout={() => void logout()}
        />

        {/* الغشاء تحت lg فقط — الدرج بيغطي المحتوى هناك */}
        {drawerOpen && (
          <button
            type="button"
            aria-label="Close menu"
            onClick={() => setDrawerOpen(false)}
            className="absolute inset-0 z-20 bg-charcoal/40 backdrop-blur-[2px] lg:hidden"
          />
        )}

        {/* ---------------------------------------------- main */}
        <div className="flex min-w-0 flex-1 flex-col">
          <header className="sticky top-0 z-10 flex items-center gap-3 border-b border-line bg-surface/85 px-4 py-3 backdrop-blur sm:px-6">
            <button
              type="button"
              onClick={() =>
                window.innerWidth >= 1024 ? setCollapsed((v) => !v) : setDrawerOpen(true)
              }
              aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
              className="rounded-lg p-2 text-muted transition-colors hover:bg-sand/60 hover:text-charcoal"
            >
              <MenuIcon className="size-5" />
            </button>

            <span className="font-display text-base tracking-[0.18em] whitespace-nowrap text-charcoal lg:hidden">
              ONSET WAY
            </span>

            <div className="ml-auto flex items-center gap-1">
              <ThemeToggle />
              <NotificationBell />

              <NavLink
                to="/profile"
                className="ml-1 hidden max-w-[160px] truncate text-xs text-muted underline-offset-4 transition-colors hover:text-charcoal hover:underline sm:block"
              >
                {user?.name}
              </NavLink>
            </div>
          </header>

          {/*
            key على المسار بيعيد تركيب المحتوى عند كل تنقّل، فتشتغل
            حركة الدخول — بلاه الصفحة بتتبدّل فجأة.
          */}
          <main key={location.pathname} data-page className="min-w-0 flex-1">
            <Outlet />
          </main>
        </div>
      </div>
    </div>
  )
}

/* ------------------------------------------------------------------ */

function Sidebar({
  collapsed,
  drawerOpen,
  onCloseDrawer,
  onLogout,
}: {
  collapsed: boolean
  drawerOpen: boolean
  onCloseDrawer: () => void
  onLogout: () => void
}) {
  return (
    <aside
      className={[
        'absolute inset-y-0 left-0 z-30 flex w-[248px] shrink-0 flex-col border-r border-line bg-surface-2',
        'transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]',
        drawerOpen ? 'translate-x-0' : '-translate-x-full',
        /* فوق lg بيرجع للتدفّق الطبيعي وبيتحكّم فيه العرض مش الإزاحة */
        'lg:relative lg:translate-x-0',
        collapsed ? 'lg:w-[74px]' : 'lg:w-[248px]',
      ].join(' ')}
    >
      <div
        className={`flex h-[57px] shrink-0 items-center gap-2.5 border-b border-line px-4 ${
          collapsed ? 'lg:justify-center lg:px-0' : ''
        }`}
      >
        {/*
          نفس الشعار تبع شاشة الدخول — كرة مرسومة على كانفاس بإسقاط
          منظوري، مش الشبكة المسطّحة. المسطّحة بحجم 32px كانت بتنقرأ
          كترس صغير مش ككرة.

          الدوران أبطأ من شاشة الدخول (34s مقابل 26s): هاد عنصر دائم
          في الواجهة، والحركة السريعة فيه بتشدّ العين بلا سبب. وبتتوقف
          تماماً مع prefers-reduced-motion — LogoSphere بترسم إطاراً
          واحداً ثابتاً وما بتشغّل الحلقة أصلاً.
        */}
        <LogoSphere className="shrink-0 text-mocha" size={30} spinSeconds={34} />

        <span
          className={`font-display tracking-[0.2em] whitespace-nowrap text-charcoal transition-opacity duration-200 ${
            collapsed ? 'lg:pointer-events-none lg:hidden' : 'opacity-100'
          }`}
        >
          ONSET WAY
        </span>

        <button
          type="button"
          onClick={onCloseDrawer}
          aria-label="Close menu"
          className="ml-auto rounded-lg p-1.5 text-muted transition-colors hover:bg-sand/60 hover:text-charcoal lg:hidden"
        >
          <CloseIcon className="size-5" />
        </button>
      </div>

      <nav className="min-h-0 flex-1 overflow-y-auto px-3 py-4">
        {SECTIONS.map((section, index) => (
          <div key={section.title ?? `group-${index}`} className={index > 0 ? 'mt-5' : ''}>
            {section.title && (
              <p
                className={`mb-1.5 px-3 text-[10px] font-medium tracking-[0.18em] text-greige uppercase transition-opacity duration-200 ${
                  collapsed ? 'lg:opacity-0' : 'opacity-100'
                }`}
              >
                {/* العنوان بيختفي بالطيّ بس بيحجز مكانه — المسافات بتضل ثابتة */}
                {section.title}
              </p>
            )}

            <ul className="space-y-0.5">
              {section.items.map((item) => (
                <li key={item.to}>
                  <SidebarLink item={item} collapsed={collapsed} />
                </li>
              ))}
            </ul>
          </div>
        ))}
      </nav>

      <div className="shrink-0 border-t border-line p-3">
        <button
          type="button"
          onClick={onLogout}
          title={collapsed ? 'Sign out' : undefined}
          className="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-muted transition-colors hover:bg-sand/60 hover:text-charcoal"
        >
          <LogoutIcon className="size-[18px] shrink-0" />
          <span
            className={`truncate transition-opacity duration-200 ${
              collapsed ? 'lg:hidden' : ''
            }`}
          >
            Sign out
          </span>
        </button>
      </div>
    </aside>
  )
}

function SidebarLink({ item, collapsed }: { item: Section; collapsed: boolean }) {
  const Icon = item.icon

  if (!item.ready) {
    return (
      <span
        title="Not built yet"
        className="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-sm text-taupe"
      >
        <Icon className="size-[18px] shrink-0" />
        <span className={collapsed ? 'lg:hidden' : ''}>{item.label}</span>
      </span>
    )
  }

  return (
    <NavLink
      to={item.to}
      end={item.end}
      title={collapsed ? item.label : undefined}
      className={({ isActive }) =>
        [
          'group relative flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm transition-colors',
          isActive
            ? 'bg-mocha/15 text-charcoal'
            : 'text-muted hover:bg-sand/60 hover:text-charcoal',
        ].join(' ')
      }
    >
      {({ isActive }) => (
        <>
          {/*
            شريط رفيع على حافة العنصر النشط. بيضل ظاهر وقت الطيّ،
            فالمستخدم بيعرف وين هو من الأيقونات وحدها.
          */}
          <span
            aria-hidden
            className={`absolute top-1/2 left-0 h-5 w-[3px] -translate-y-1/2 rounded-r-full bg-mocha transition-opacity duration-200 ${
              isActive ? 'opacity-100' : 'opacity-0'
            }`}
          />

          <Icon
            className={`size-[18px] shrink-0 transition-colors ${
              isActive ? 'text-mocha' : ''
            }`}
          />

          <span className={`truncate ${collapsed ? 'lg:hidden' : ''}`}>{item.label}</span>
        </>
      )}
    </NavLink>
  )
}

export { Button }
