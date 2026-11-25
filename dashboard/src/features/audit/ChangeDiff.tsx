import { useMemo, useState, type ReactNode } from 'react'
import { formatDateTime } from '@/lib/date'
import { humanize } from './actionMeta'
import type { ChangeSet } from './types'

/*
|--------------------------------------------------------------------------
| Change Diff
|--------------------------------------------------------------------------
|
| old_values و new_values أعمدة jsonb حرّة، فما في شكل ثابت نبني عليه
| — منتعامل معها كقاموس ومنقارن مفتاح بمفتاح.
|
| ثلاث حالات، والشكل بيتغيّر حسبها:
|
|   old = null   إنشاء  → قائمة "انضبط على"
|   new = null   حذف    → قائمة "كان"
|   الاثنين      تعديل  → عمودان قبل/بعد
|
| الحقول اللي ما تغيّرت مخفيّة افتراضياً. سبب عملي: mail_settings
| بتكتب الحقول السبعة كلها في كل حفظ، فحفظ غيّر حقل واحد بيطلع
| سبع صفوف ستة منها ضجيج.
|
*/

export function ChangeDiff({ old: oldValues, next }: { old: ChangeSet; next: ChangeSet }) {
  const [showUnchanged, setShowUnchanged] = useState(false)

  const rows = useMemo(() => {
    const keys = new Set([...Object.keys(oldValues ?? {}), ...Object.keys(next ?? {})])

    return [...keys].sort().map((key) => {
      const before = oldValues?.[key]
      const after = next?.[key]

      return {
        key,
        before,
        after,
        /* JSON.stringify كافية هون: القيم كلها جاية من jsonb أصلاً */
        changed: JSON.stringify(before ?? null) !== JSON.stringify(after ?? null),
      }
    })
  }, [oldValues, next])

  if (rows.length === 0) {
    return <p className="text-xs text-greige">No field values were recorded for this action.</p>
  }

  const mode: 'created' | 'deleted' | 'changed' =
    oldValues === null && next !== null
      ? 'created'
      : next === null && oldValues !== null
        ? 'deleted'
        : 'changed'

  const changedRows = rows.filter((row) => row.changed)
  const hiddenCount = rows.length - changedRows.length
  const visible = mode === 'changed' && !showUnchanged ? changedRows : rows

  return (
    <div>
      {mode === 'changed' && changedRows.length === 0 && (
        /*
          بيصير فعلاً: الخدمة بتسجّل كل حقل قابل للتدقيق حتى لو الحفظ
          ما غيّر إشي. الصمت هون بيخلّي المدقّق يفكّر إن في عطل عرض.
        */
        <p className="mb-3 rounded-lg border border-line bg-sand-50 px-3 py-2 text-xs text-muted">
          Saved without changing any recorded value.
        </p>
      )}

      {visible.length > 0 && (
        <div className="overflow-hidden rounded-lg border border-line">
          <table className="w-full text-left text-xs">
            <thead>
              <tr className="border-b border-line bg-sand-50 text-[11px] font-medium tracking-wide text-muted uppercase">
                <th className="px-3.5 py-2 font-medium">Field</th>

                {mode === 'changed' ? (
                  <>
                    <th className="px-3.5 py-2 font-medium">Before</th>
                    <th className="px-3.5 py-2 font-medium">After</th>
                  </>
                ) : (
                  <th className="px-3.5 py-2 font-medium">
                    {mode === 'created' ? 'Set to' : 'Was'}
                  </th>
                )}
              </tr>
            </thead>

            <tbody className="divide-y divide-line bg-surface">
              {visible.map((row) => (
                <tr key={row.key} className={row.changed ? '' : 'opacity-60'}>
                  <td className="px-3.5 py-2 align-top whitespace-nowrap text-muted">
                    {humanize(row.key)}
                  </td>

                  {mode === 'changed' ? (
                    <>
                      <td className="w-[38%] px-3.5 py-2 align-top">
                        <Value value={row.before} muted />
                      </td>
                      <td className="w-[38%] px-3.5 py-2 align-top">
                        <Value value={row.after} highlight={row.changed} />
                      </td>
                    </>
                  ) : (
                    <td className="px-3.5 py-2 align-top">
                      <Value value={mode === 'created' ? row.after : row.before} />
                    </td>
                  )}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {mode === 'changed' && hiddenCount > 0 && (
        <button
          type="button"
          onClick={() => setShowUnchanged((v) => !v)}
          className="mt-2 text-xs text-muted underline underline-offset-4 hover:text-charcoal"
        >
          {showUnchanged
            ? 'Hide unchanged fields'
            : `Show ${hiddenCount} unchanged field${hiddenCount === 1 ? '' : 's'}`}
        </button>
      )}
    </div>
  )
}

/* ------------------------------------------------------------------ */

const ISO_DATE = /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/

function Value({
  value,
  muted = false,
  highlight = false,
}: {
  value: unknown
  muted?: boolean
  highlight?: boolean
}): ReactNode {
  const tone = muted ? 'text-muted' : 'text-charcoal'

  if (value === null || value === undefined || value === '') {
    return <span className="text-greige">—</span>
  }

  /*
    الخدمات بتكتب '[redacted]' مكان الأسرار — القيمة الحقيقية ما
    بتوصل للسجل. منعرضها كشارة عشان تبيّن إنها اتغيّرت بلا ما توحي
    إن هاد هو النص المخزَّن.
  */
  if (value === '[redacted]') {
    return (
      <span className="inline-flex items-center rounded-full border border-line bg-sand px-2 py-0.5 text-[11px] font-medium text-muted">
        hidden
      </span>
    )
  }

  if (typeof value === 'boolean') {
    return <span className={tone}>{value ? 'Yes' : 'No'}</span>
  }

  if (typeof value === 'number') {
    return <span className={`${tone} tabular-nums`}>{value.toLocaleString()}</span>
  }

  if (typeof value === 'string') {
    if (ISO_DATE.test(value)) {
      return <span className={`${tone} whitespace-nowrap`}>{formatDateTime(value)}</span>
    }

    return (
      <span className={`${tone} break-words ${highlight ? 'font-medium' : ''}`}>{value}</span>
    )
  }

  /* كائنات ومصفوفات — JSON مقروء بدل [object Object] */
  return (
    <code className="block break-words whitespace-pre-wrap text-[11px] text-muted">
      {JSON.stringify(value, null, 1)}
    </code>
  )
}
