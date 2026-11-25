/*
| أيقونات inline بدل مكتبة كاملة — الشاشات محتاجة ستة أشكال بس،
| وإضافة اعتمادية لأجلهم بتكبّر الحزمة بلا مقابل.
|
| كلها stroke-based بنفس الوزن (1.5) عشان تتناغم مع خفّة Velora.
*/

type IconProps = { className?: string }

const base = 'size-4 shrink-0'

export function MailIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <rect x="2.5" y="5" width="19" height="14" rx="2.5" />
      <path d="m3.5 7 8.5 6 8.5-6" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function LockIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <rect x="4.5" y="10" width="15" height="10.5" rx="2.5" />
      <path d="M8 10V7.5a4 4 0 1 1 8 0V10" strokeLinecap="round" />
    </svg>
  )
}

export function UserIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <circle cx="12" cy="8" r="3.75" />
      <path d="M4.5 20c0-3.6 3.4-6 7.5-6s7.5 2.4 7.5 6" strokeLinecap="round" />
    </svg>
  )
}

export function KeyIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <circle cx="8" cy="12" r="4" />
      <path d="M12 12h9M18 12v3.5M15.5 12v2.5" strokeLinecap="round" />
    </svg>
  )
}

export function ArrowRightIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="M4 12h15m-5.5-5.5L19.5 12 13.5 17.5" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function EyeIcon({ open, className = '' }: IconProps & { open: boolean }) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path
        d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
      <circle cx="12" cy="12" r="3" />
      {!open && <path d="m4 20 16-16" strokeLinecap="round" />}
    </svg>
  )
}

/* غصن الزيتون — العنصر الزخرفي المتكرر في هوية Velora */
export function SprigIcon({ className = '' }: IconProps) {
  return (
    <svg
      /* بلا base بيطلع 0×0 لما ما ينمرّر مقاس — باقي الأيقونات بتحمل مقاسها بنفسها */
      className={`${base} ${className}`}
      viewBox="0 0 64 64"
      fill="none"
      stroke="currentColor"
      strokeWidth={1}
      aria-hidden
    >
      <path d="M10 56C22 46 34 32 44 14" strokeLinecap="round" />
      <path d="M26 36c-5-3-7-8-6-13 5 1 9 5 10 11M32 27c-2-6 0-11 4-14 3 4 3 10 0 15M38 20c4-4 9-5 14-4-2 5-7 8-13 8" />
    </svg>
  )
}

/* ------------------------------------------------------------------ */
/* Plans                                                               */
/* ------------------------------------------------------------------ */

export function UsersIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <circle cx="9" cy="8" r="3.25" />
      <path d="M3.5 19c0-3.1 2.5-5.25 5.5-5.25S14.5 15.9 14.5 19" strokeLinecap="round" />
      <path d="M16 5.6a3.25 3.25 0 0 1 0 6.3M17.5 13.9c1.9.6 3.2 2.4 3.2 4.6" strokeLinecap="round" />
    </svg>
  )
}

/* واجهة محل — الفرع في سياق الصالونات */
export function BranchIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="M4 9.5V19a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1V9.5" strokeLinecap="round" />
      <path
        d="M3 6.2 4.4 3.6A1 1 0 0 1 5.3 3h13.4a1 1 0 0 1 .9.6L21 6.2a2.6 2.6 0 0 1-4.5 2.5 2.6 2.6 0 0 1-4.5 0 2.6 2.6 0 0 1-4.5 0A2.6 2.6 0 0 1 3 6.2Z"
        strokeLinejoin="round"
      />
      <path d="M9.75 20v-4.75h4.5V20" strokeLinecap="round" />
    </svg>
  )
}

export function TagIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path
        d="M11.4 3H4a1 1 0 0 0-1 1v7.4a2 2 0 0 0 .6 1.4l7.6 7.6a2 2 0 0 0 2.8 0l6.8-6.8a2 2 0 0 0 0-2.8L13.2 3.6a2 2 0 0 0-1.8-.6Z"
        strokeLinejoin="round"
      />
      <circle cx="7.75" cy="7.75" r="1.35" />
    </svg>
  )
}

export function UndoIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="M4 9h9a5.5 5.5 0 0 1 0 11h-5" strokeLinecap="round" strokeLinejoin="round" />
      <path d="M7.5 5 3.5 9l4 4" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function PinIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11Z" strokeLinejoin="round" />
      <circle cx="12" cy="10" r="2.6" />
    </svg>
  )
}

/* ------------------------------------------------------------------ */
/* Shell                                                               */
/* ------------------------------------------------------------------ */

export function MenuIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="M4 7h16M4 12h16M4 17h16" strokeLinecap="round" />
    </svg>
  )
}

export function CloseIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="m6 6 12 12M18 6 6 18" strokeLinecap="round" />
    </svg>
  )
}

export function BellIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path
        d="M18 9a6 6 0 1 0-12 0c0 4.2-1.4 5.6-1.9 6.1a.6.6 0 0 0 .4 1h15a.6.6 0 0 0 .4-1c-.5-.5-1.9-1.9-1.9-6.1Z"
        strokeLinejoin="round"
      />
      <path d="M10 19a2.2 2.2 0 0 0 4 0" strokeLinecap="round" />
    </svg>
  )
}

export function SunIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <circle cx="12" cy="12" r="4" />
      <path
        d="M12 3v2m0 14v2M3 12h2m14 0h2M5.6 5.6l1.4 1.4m10 10 1.4 1.4m0-12.8-1.4 1.4m-10 10-1.4 1.4"
        strokeLinecap="round"
      />
    </svg>
  )
}

export function MoonIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="M20 14.2A8.2 8.2 0 0 1 9.8 4a8.4 8.4 0 1 0 10.2 10.2Z" strokeLinejoin="round" />
    </svg>
  )
}

/* ------------------------------------------------------------------ */
/* Sidebar                                                             */
/* ------------------------------------------------------------------ */

export function GaugeIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M4.5 17a8.5 8.5 0 1 1 15 0" strokeLinecap="round" />
      <path d="m12 13 3.5-3.5" strokeLinecap="round" />
      <circle cx="12" cy="13.5" r="1.3" />
    </svg>
  )
}

export function BoltIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M13.5 3 5.5 13.2h5L10 21l8.2-10.4h-5L13.5 3Z" strokeLinejoin="round" />
    </svg>
  )
}

export function CardIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <rect x="3" y="5.5" width="18" height="13" rx="2.5" />
      <path d="M3 10h18" />
    </svg>
  )
}

export function RepeatIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M4 10a5 5 0 0 1 5-5h9" strokeLinecap="round" />
      <path d="m15.5 2.5 3 2.5-3 2.5" strokeLinecap="round" strokeLinejoin="round" />
      <path d="M20 14a5 5 0 0 1-5 5H6" strokeLinecap="round" />
      <path d="m8.5 21.5-3-2.5 3-2.5" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function BuildingIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M4 20V5.5A1.5 1.5 0 0 1 5.5 4h7A1.5 1.5 0 0 1 14 5.5V20" strokeLinejoin="round" />
      <path d="M14 10h4.5A1.5 1.5 0 0 1 20 11.5V20" strokeLinejoin="round" />
      <path d="M2.5 20h19M7 8h4M7 12h4M7 16h4M17 14h1M17 17h1" strokeLinecap="round" />
    </svg>
  )
}

export function UsersGroupIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <circle cx="9" cy="8" r="3.2" />
      <path d="M3.5 19c0-3 2.5-5.2 5.5-5.2s5.5 2.2 5.5 5.2" strokeLinecap="round" />
      <path d="M16 5.6a3.2 3.2 0 0 1 0 6.3M17.5 13.9c1.9.6 3.2 2.4 3.2 4.6" strokeLinecap="round" />
    </svg>
  )
}

export function ShieldIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M12 3 5 6v6c0 4.2 2.9 7.6 7 9 4.1-1.4 7-4.8 7-9V6l-7-3Z" strokeLinejoin="round" />
    </svg>
  )
}

export function ChartIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M4 20V4M4 20h16" strokeLinecap="round" />
      <path d="M8 16v-4M12.5 16V7.5M17 16v-6" strokeLinecap="round" />
    </svg>
  )
}

export function ListIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M8.5 6.5h11M8.5 12h11M8.5 17.5h11M4.5 6.5h.01M4.5 12h.01M4.5 17.5h.01" strokeLinecap="round" />
    </svg>
  )
}

export function FileIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M13.5 3H7a1.5 1.5 0 0 0-1.5 1.5v15A1.5 1.5 0 0 0 7 21h10a1.5 1.5 0 0 0 1.5-1.5V8l-5-5Z" strokeLinejoin="round" />
      <path d="M13.5 3v5h5" strokeLinejoin="round" />
    </svg>
  )
}

export function LogoutIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <path d="M14 4h3.5A1.5 1.5 0 0 1 19 5.5v13a1.5 1.5 0 0 1-1.5 1.5H14" strokeLinecap="round" />
      <path d="M10 8 6 12l4 4M6 12h9" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function PanelIcon({ className = '' }: IconProps) {
  return (
    <svg className={`${base} ${className}`} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={1.5} aria-hidden>
      <rect x="3" y="4.5" width="18" height="15" rx="2.5" />
      <path d="M9.5 4.5v15" />
    </svg>
  )
}

export function CompassIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <circle cx="12" cy="12" r="9" />
      <path d="m15.2 8.8-1.9 4.5-4.5 1.9 1.9-4.5 4.5-1.9Z" strokeLinejoin="round" />
    </svg>
  )
}

export function GlobeIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <circle cx="12" cy="12" r="9" />
      <path d="M3 12h18" />
      {/* قوسان بيوهموا بالانحناء الكروي — خط طولي أصم بيبين مسطّح */}
      <path d="M12 3c2.6 2.6 2.6 15.4 0 18M12 3c-2.6 2.6-2.6 15.4 0 18" />
    </svg>
  )
}

export function CheckIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={2}
      aria-hidden
    >
      <path d="m4.5 12.5 5 5 10-11" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function ChevronDownIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <path d="m6 9.5 6 6 6-6" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function PhoneIcon({ className = '' }: IconProps) {
  return (
    <svg
      className={`${base} ${className}`}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth={1.5}
      aria-hidden
    >
      <rect x="6.5" y="2.5" width="11" height="19" rx="2.5" />
      <path d="M10.5 5.5h3" strokeLinecap="round" />
      <path d="M11 18.5h2" strokeLinecap="round" />
    </svg>
  )
}
