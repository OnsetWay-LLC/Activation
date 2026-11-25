import type { ReactNode } from 'react'
import { useQueries } from '@tanstack/react-query'
import { NavLink } from 'react-router-dom'
import { Button, Card } from '@/components/ui'
import {
  BoltIcon,
  BuildingIcon,
  CardIcon,
  ListIcon,
  MailIcon,
  ShieldIcon,
  TagIcon,
  UsersGroupIcon,
} from '@/components/icons'
import { listAdmins } from '@/features/admins/api'
import { getMailSettings } from '@/features/mail/api'
import { listPlans } from '@/features/plans/api'
import { listRoles } from '@/features/roles/api'

/*
|--------------------------------------------------------------------------
| Start Here
|--------------------------------------------------------------------------
|
| شاشتان في وحدة: قائمة تجهيز لمرة واحدة، ورحلة العميل اللي بتتكرّر.
|
| قائمة التجهيز **مش ثابتة**: كل بند بيستعلم عن حالته الحقيقية من
| نفس النقطة اللي بتخدم شاشته. قائمة مكتوبة بالإيد بتقول "اعمل كذا"
| بلا ما تعرف إذا انعمل — وهاي بتعرف.
|
| الاستعلامات الأربعة بتستخدم نفس مفاتيح الكاش تبع شاشاتها، فلو
| المستخدم زار أي شاشة منهم قبل شوي، البند بيتعبّى فوراً بلا طلب.
|
| الرحلة تحت مقسومة صراحة: خطوات العميل وخطواتك. الخلط بينهم هو
| أكثر إشي بيضيّع الأدمن — "ليش الصالون ما اشتغل؟" غالباً لأن خطوة
| العميل لسه ما صارت، مش لأن في عطل.
|
*/

export default function StartHerePage() {
  const [mail, plans, roles, admins] = useQueries({
    queries: [
      { queryKey: ['mail-settings'], queryFn: getMailSettings },
      { queryKey: ['plans', 1], queryFn: () => listPlans(1) },
      { queryKey: ['roles'], queryFn: listRoles },
      /* قائمة الأدمن محصورة بالسوبر أدمن — retry: false عشان 403 ما تتكرّر */
      { queryKey: ['admins'], queryFn: listAdmins, retry: false },
    ],
  })

  const setup: SetupStep[] = [
    {
      icon: MailIcon,
      title: 'Turn on email',
      body: 'Nothing leaves the platform without it — activation links, invoices, password resets.',
      to: '/settings/mail',
      cta: 'Open email settings',
      loading: mail.isPending,
      done: Boolean(mail.data?.is_active),
      /* محفوظة بس مطفية حالة وسط حقيقية — الإيميلات بتروح لإعدادات .env */
      warn:
        mail.data && !mail.data.is_active
          ? 'Saved but switched off — mail falls back to the server environment.'
          : undefined,
    },
    {
      icon: ListIcon,
      title: 'Create at least one plan',
      body: 'A plan is what a client buys: how many users and branches, and what each costs.',
      to: '/plans',
      cta: 'Open plans',
      loading: plans.isPending,
      done: (plans.data?.items ?? []).some((plan) => plan.is_active),
      warn:
        plans.data && plans.data.items.length > 0 && !plans.data.items.some((p) => p.is_active)
          ? 'You have plans, but none are active — clients cannot pick any of them.'
          : undefined,
    },
    {
      icon: ShieldIcon,
      title: 'Define a role',
      body: 'A role is a bundle of permissions. Create one before inviting anyone.',
      to: '/roles',
      cta: 'Open roles',
      loading: roles.isPending,
      /* super_admin موجود دايماً، فوجود دور تاني هو المؤشّر */
      done: (roles.data ?? []).some((role) => !role.is_system),
      optional: true,
    },
    {
      icon: UsersGroupIcon,
      title: 'Invite your team',
      body: 'Give each person their own account so the audit log shows who did what.',
      to: '/admins',
      cta: 'Open admins',
      loading: admins.isPending,
      done: (admins.data ?? []).length > 1,
      optional: true,
      unavailable: admins.isError,
    },
  ]

  const remaining = setup.filter((step) => !step.done && !step.optional).length

  return (
    <div className="relative mx-auto max-w-[1180px] px-6 py-9">
      {/* نفس البقع المحيطة تبع شاشة الخطط — الألواح هون زجاجية كمان */}
      <div aria-hidden className="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
        <span className="absolute -top-20 left-1/4 size-[420px] rounded-full bg-mocha/[0.12] blur-[90px]" />
        <span className="absolute top-72 -right-16 size-[360px] rounded-full bg-taupe/[0.16] blur-[90px]" />
      </div>

      <header className="mb-7">
        <h1 className="text-3xl text-charcoal">Start here</h1>
        <p className="mt-1.5 max-w-xl text-sm text-muted">
          {remaining === 0
            ? 'Setup is done. Below is what happens every time a customer signs up, and where you come in.'
            : `${remaining} thing${remaining === 1 ? '' : 's'} left before the platform can sell anything.`}
        </p>
      </header>

      {/* ---------------------------------------------- setup */}
      <section className="mb-10">
        <SectionTitle>First — set it up once</SectionTitle>

        <ol className="mt-4 grid gap-4 sm:grid-cols-2">
          {setup.map((step, index) => (
            <SetupCard key={step.title} step={step} number={index + 1} />
          ))}
        </ol>
      </section>

      {/* ---------------------------------------------- journey */}
      <section>
        <SectionTitle>Then — your route, screen by screen</SectionTitle>

        <p className="mt-2 max-w-2xl text-sm text-muted">
          Open them in this order. Two of these steps create records on their own — they are marked
          where they happen, so you know what already exists before you move on.
        </p>

        <ol className="relative mt-6">
          {/*
            الخيط الواصل. مرسوم مرة على القائمة كلها بدل حدّ على كل
            عنصر — الحدود المتقطّعة بتترك فجوات عند الحشو.
          */}
          <span
            aria-hidden
            className="absolute top-4 bottom-10 left-[21px] w-px bg-gradient-to-b from-mocha/40 via-line to-line"
          />

          {ROUTE.map((step, index) => (
            <RouteStep key={step.screen} step={step} number={index + 1} />
          ))}
        </ol>
      </section>

    </div>
  )
}

/* ------------------------------------------------------------------ */

type SetupStep = {
  icon: typeof MailIcon
  title: string
  body: string
  to: string
  cta: string
  loading: boolean
  done: boolean
  warn?: string
  optional?: boolean
  unavailable?: boolean
}

function SetupCard({ step, number }: { step: SetupStep; number: number }) {
  const Icon = step.icon

  return (
    <li>
      <Card
        className={`h-full border-line/70 bg-surface/70 p-5 backdrop-blur-xl transition-colors ${
          step.done ? 'border-success/30' : ''
        }`}
      >
        <div className="flex items-start gap-3.5">
          <span
            aria-hidden
            className={`flex size-9 shrink-0 items-center justify-center rounded-full border text-xs tabular-nums transition-colors ${
              step.done
                ? 'border-success/30 bg-success/12 text-success'
                : 'border-line bg-sand-50 text-muted'
            }`}
          >
            {step.done ? <CheckMark /> : number}
          </span>

          <div className="min-w-0 flex-1">
            <div className="flex flex-wrap items-center gap-2">
              <h3 className="text-charcoal">{step.title}</h3>

              {step.optional && (
                <span className="rounded-full border border-line bg-sand-50 px-2 py-0.5 text-[11px] font-medium text-muted">
                  optional
                </span>
              )}
            </div>

            <p className="mt-1 text-sm text-muted">{step.body}</p>

            {step.warn && (
              <p className="mt-2 rounded-lg border border-warning/25 bg-warning/10 px-3 py-2 text-xs text-warning">
                {step.warn}
              </p>
            )}

            {/*
              الحالة بتنقرأ من نقطة حقيقية، فلازم نميّز "لسه بنحمّل"
              عن "مش معمول" — الأخضر قبل ما توصل البيانات كذب.
            */}
            <div className="mt-3 flex flex-wrap items-center gap-3">
              {step.loading ? (
                <span className="text-xs text-greige">Checking…</span>
              ) : step.unavailable ? (
                <span className="text-xs text-greige">
                  Only the super admin can check this.
                </span>
              ) : (
                <NavLink to={step.to}>
                  <Button variant={step.done ? 'secondary' : 'primary'}>
                    {step.done ? 'Review' : step.cta}
                  </Button>
                </NavLink>
              )}

              <Icon className="size-4 text-taupe" />
            </div>
          </div>
        </div>
      </Card>
    </li>
  )
}

/* ------------------------------------------------------------------ */

type RouteStep = {
  /** اسم الشاشة كما هو في العمود الجانبي — عشان يلاقيها بلا ترجمة ذهنية. */
  screen: string
  to: string
  icon: typeof MailIcon
  /** شو بتعمل هناك. جملة واحدة، فعل أمر. */
  action: string
  /** متى تتخطّاها. */
  skipWhen?: string
  /** شو بينخلق نتيجة هذه الخطوة — بينعرض كشريط تحتها. */
  creates?: string[]
  note?: string
}

/*
| المسار مرتّب زي ما بيفتحه الأدمن فعلياً، مش زي ما بتصير الأحداث.
| العميل بيعمل أشياء بينها (بيسجّل، بيدفع، بيفتح الرابط) بس هو ما
| بيفتح هالشاشات — فذكرها كخطوات كان بيطوّل المسار بلا فايدة.
|
| اللي بينخلق تلقائياً معلّم عند خطوته بالذات، لأن هاد أكثر إشي
| بيتلغبط: الاشتراك بينخلق من تأكيد الدفعة، والمستأجر بينخلق لما
| يفتح العميل الرابط — ولا واحد فيهم بينعمل بالإيد.
*/
const ROUTE: RouteStep[] = [
  {
    screen: 'Registrations',
    to: '/registrations',
    icon: UsersGroupIcon,
    action: 'See who signed up and confirmed their email.',
  },
  {
    screen: 'Quotes',
    to: '/quotes',
    icon: TagIcon,
    action: 'Set the agreed price and approve it — that emails the client.',
    skipWhen: 'Only if the client asked for a custom price. Standard plans skip this.',
  },
  {
    screen: 'Payments',
    to: '/payments',
    icon: CardIcon,
    action: 'Find the transfer waiting for you. Open it and check the reference.',
  },
  {
    screen: 'Payments → Verify',
    to: '/payments',
    icon: CardIcon,
    action: 'Confirm the money arrived. There is no undo.',
    creates: ['Subscription', 'Invoice', 'Receipt'],
    note: 'It does not create the activation link — that is the next step, by hand.',
  },
  {
    screen: 'Activations',
    to: '/activations',
    icon: BoltIcon,
    action: 'Generate the link, then send it to the client.',
  },
  {
    screen: 'Customers',
    to: '/tenants',
    icon: BuildingIcon,
    action: 'Watch the setup finish. If it fails, retry it from Activations.',
    creates: ['Product tenant'],
    note: 'Appears only after the client opens the link — not when you send it.',
  },
]

function RouteStep({ step, number }: { step: RouteStep; number: number }) {
  const Icon = step.icon
  const last = number === ROUTE.length

  return (
    <li className={`relative flex gap-4 ${last ? '' : 'pb-5'}`}>
      <span
        aria-hidden
        className="relative z-10 mt-1 flex size-[42px] shrink-0 items-center justify-center rounded-full border border-line bg-surface font-display text-lg text-charcoal tabular-nums"
      >
        {number}
      </span>

      <div className="min-w-0 flex-1">
        <Card className="border-line/70 bg-surface/70 px-5 py-4 backdrop-blur-xl">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex min-w-0 items-center gap-2.5">
              <Icon className="size-4 shrink-0 text-mocha" />
              <h3 className="truncate text-charcoal">{step.screen}</h3>
            </div>

            <NavLink to={step.to}>
              <Button variant="secondary">Open</Button>
            </NavLink>
          </div>

          <p className="mt-2 text-sm text-muted">{step.action}</p>

          {step.skipWhen && (
            <p className="mt-2 rounded-lg border border-line bg-sand-50 px-3 py-2 text-xs text-muted">
              {step.skipWhen}
            </p>
          )}

          {/*
            شريط "بينخلق" — هاد جوهر الشاشة. الأدمن بيضغط زر وبيصير
            في سجلات ما طلبها صراحة، فلازم تكون مكتوبة عند الزر مش
            بعدين.
          */}
          {step.creates && (
            <div className="mt-3 flex flex-wrap items-center gap-2 border-t border-line/70 pt-3">
              <span className="text-[11px] font-medium tracking-[0.14em] text-greige uppercase">
                creates
              </span>

              {step.creates.map((item) => (
                <span
                  key={item}
                  className="inline-flex items-center gap-1.5 rounded-full border border-success/30 bg-success/12 px-2.5 py-0.5 text-xs text-success"
                >
                  <CheckMark />
                  {item}
                </span>
              ))}
            </div>
          )}

          {step.note && (
            <p className="mt-2 text-[11px] font-medium text-warning">{step.note}</p>
          )}
        </Card>
      </div>
    </li>
  )
}

function SectionTitle({ children }: { children: ReactNode }) {
  return (
    <h2 className="flex items-center gap-3 text-[11px] font-medium tracking-[0.18em] text-muted uppercase">
      {children}
      <span aria-hidden className="h-px flex-1 bg-line" />
    </h2>
  )
}

function CheckMark() {
  return (
    <svg viewBox="0 0 14 14" className="size-3.5" fill="none" stroke="currentColor" strokeWidth={2}>
      <path d="M2.5 7.4 5.6 10.5 11.5 4" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}
