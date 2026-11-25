import { useState } from 'react'
import { Checkbox } from '@/components/Checkbox'
import type { PermissionGroup } from './api'

/*
|--------------------------------------------------------------------------
| Permission Picker
|--------------------------------------------------------------------------
|
| منتقي بعمودين: الموديولات يسار، صلاحيات الموديول المختار يمين.
|
| كان قبل يعرض الـ14 موديول مفتوحين فوق بعض — 39 خانة في عمود واحد
| طويل، بيخلّي المستخدم يلفّ ويدوّر بدل ما يختار. بالفئات بيشوف موديول
| واحد بالمرة، والعداد جنب كل موديول بيبيّن شو اختار بلا ما يفتحه.
|
*/

export function PermissionPicker({
  groups,
  selected,
  onToggle,
  onToggleModule,
}: {
  groups: PermissionGroup[]
  selected: Set<string>
  onToggle: (key: string) => void
  onToggleModule: (keys: string[]) => void
}) {
  const [activeModule, setActiveModule] = useState<string | null>(groups[0]?.module ?? null)

  const active = groups.find((g) => g.module === activeModule) ?? groups[0]

  if (!active) {
    return <p className="py-8 text-center text-sm text-greige">No permissions available.</p>
  }

  const activeKeys = active.permissions.map((p) => p.key)
  const allOn = activeKeys.every((k) => selected.has(k))

  return (
    <div className="grid overflow-hidden rounded-lg border border-line sm:grid-cols-[minmax(150px,0.42fr)_1fr]">
      {/* ------------------------------------------------ modules */}
      <div className="border-b border-line bg-sand/30 sm:border-r sm:border-b-0">
        <p className="border-b border-line px-4 py-2.5 text-[11px] font-medium tracking-[0.16em] text-muted uppercase">
          Module
        </p>

        <ul className="max-h-[280px] overflow-y-auto">
          {groups.map((group) => {
            const count = group.permissions.filter((p) => selected.has(p.key)).length
            const isActive = group.module === active.module

            return (
              <li key={group.module}>
                <button
                  type="button"
                  onClick={() => setActiveModule(group.module)}
                  aria-current={isActive}
                  className={`flex w-full items-center justify-between gap-2 px-4 py-2.5 text-left text-sm transition-colors ${
                    isActive
                      ? 'bg-surface text-charcoal'
                      : 'text-muted hover:bg-surface/60 hover:text-charcoal'
                  }`}
                >
                  <span className="min-w-0 truncate capitalize">
                    {group.module.replace(/[_-]/g, ' ')}
                  </span>

                  {/*
                    العدّاد بيبيّن شو مختار داخل الموديول بلا ما تفتحه —
                    بدونه لازم تمر على كل موديول عشان تتأكد شو اخترت.
                  */}
                  {count > 0 && (
                    <span className="shrink-0 rounded-full bg-mocha px-1.5 py-0.5 text-[11px] font-medium text-white tabular-nums">
                      {count}
                    </span>
                  )}
                </button>
              </li>
            )
          })}
        </ul>
      </div>

      {/* ------------------------------------------------ permissions */}
      <div className="min-w-0">
        <div className="flex items-center justify-between gap-3 border-b border-line px-4 py-2.5">
          <span className="min-w-0 truncate text-[11px] font-medium tracking-[0.16em] text-muted uppercase">
            {active.module.replace(/[_-]/g, ' ')}
          </span>

          <button
            type="button"
            onClick={() => onToggleModule(activeKeys)}
            className="shrink-0 text-xs text-muted underline underline-offset-4 hover:text-charcoal"
          >
            {allOn ? 'Clear all' : 'Select all'}
          </button>
        </div>

        <div className="max-h-[280px] space-y-2.5 overflow-y-auto px-4 py-3">
          {active.permissions.map((permission) => (
            <Checkbox
              key={permission.key}
              id={`perm-${permission.key}`}
              checked={selected.has(permission.key)}
              onChange={() => onToggle(permission.key)}
            >
              {permission.name}
            </Checkbox>
          ))}
        </div>
      </div>
    </div>
  )
}
