/*
|--------------------------------------------------------------------------
| Onset Way Brand Mark
|--------------------------------------------------------------------------
|
| شبكة عقد موصولة بأوتار — محسوبة رياضياً مش مرسومة يدوياً، فبتضل
| متناظرة تماماً بأي مقاس وبتتحجّم بلا فقدان حدّة.
|
| بلا خلفية، و currentColor عشان تاخد لون النص المحيط فيها — فبتتطابق
| مع الشعار النصي تلقائياً بلا تكرار قيمة اللون.
|
*/

const NODES = 12
const R = 38 /* نصف قطر دائرة العقد */
const CENTER = 50

/* زوايا البداية من الأعلى (-90°) عشان تطلع عقدة فوق بالنص */
const POINTS = Array.from({ length: NODES }, (_, i) => {
  const angle = (i / NODES) * Math.PI * 2 - Math.PI / 2
  return {
    x: CENTER + R * Math.cos(angle),
    y: CENTER + R * Math.sin(angle),
  }
})

/*
| كل عقدة بتنوصل بجيرانها على مسافة 1 و 2 و 5.
| الـ 1 بيرسم الإطار الخارجي، الـ 2 بيعمل الطبقة الثانية،
| والـ 5 بيعمل النجمة الداخلية اللي بتعطي الكثافة.
|
| Set بتمنع رسم نفس الوتر مرتين — بلاها كل خط بينرسم مرتين
| فالشفافية بتتضاعف عند التقاطعات.
*/
const CHORDS = (() => {
  const seen = new Set<string>()
  const list: Array<[number, number]> = []

  for (let i = 0; i < NODES; i++) {
    for (const step of [1, 2, 5]) {
      const j = (i + step) % NODES
      const key = i < j ? `${i}-${j}` : `${j}-${i}`
      if (seen.has(key)) continue
      seen.add(key)
      list.push([i, j])
    }
  }

  return list
})()

export function BrandMark({ className = '' }: { className?: string }) {
  return (
    <svg viewBox="0 0 100 100" className={className} fill="none" aria-hidden>
      <g stroke="currentColor" strokeWidth={1.2} strokeLinecap="round" opacity={0.45}>
        {CHORDS.map(([a, b]) => (
          <line
            key={`${a}-${b}`}
            x1={POINTS[a].x}
            y1={POINTS[a].y}
            x2={POINTS[b].x}
            y2={POINTS[b].y}
          />
        ))}
      </g>

      <g fill="currentColor">
        {POINTS.map((p, i) => (
          <circle key={i} cx={p.x} cy={p.y} r={3.6} />
        ))}
      </g>
    </svg>
  )
}
