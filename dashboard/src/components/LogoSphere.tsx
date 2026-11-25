import { useEffect, useRef, useState } from 'react'

/*
|--------------------------------------------------------------------------
| Logo Sphere
|--------------------------------------------------------------------------
|
| كرة جيوديسية ذهبية بتدور ثلاثي الأبعاد — نفس شعار Onset Way.
|
| ليش canvas مش SVG: الشعار فيه 162 عقدة و 480 ضلع. تحديثهم كعناصر DOM
| كل إطار يعني 642 عملية تغيير خصائص × 60 مرة بالثانية — المتصفح بينهار.
| canvas بيرسمهم كلهم في تمريرة وحدة بلا شجرة DOM أصلاً.
|
| ليش مش three.js: المكتبة ~150KB مضغوطة لمجسّم واحد بسيط. الرياضيات
| المطلوبة هون دوران حول محورين وإسقاط منظوري — أقل من 30 سطر.
|
| الهندسة: إيكوسهدرون مقسّم مرتين. التقسيم بينتج مثلثات شبه متساوية
| موزّعة بانتظام على الكرة — وهاد اللي بيعطي الشكل الجيوديسي المنتظم
| بدل تجمّع العقد عند القطبين اللي بيصير مع التوزيع بخطوط الطول والعرض.
|
*/

type Vec3 = [number, number, number]

/* ------------------------------------------------------------------ */
/* Geometry — محسوبة مرة وحدة وقت تحميل الموديول                        */
/* ------------------------------------------------------------------ */

function buildIcosphere(subdivisions: number): { points: Vec3[]; edges: Array<[number, number]> } {
  const t = (1 + Math.sqrt(5)) / 2

  let points: Vec3[] = [
    [-1, t, 0], [1, t, 0], [-1, -t, 0], [1, -t, 0],
    [0, -1, t], [0, 1, t], [0, -1, -t], [0, 1, -t],
    [t, 0, -1], [t, 0, 1], [-t, 0, -1], [-t, 0, 1],
  ]

  let faces: Array<[number, number, number]> = [
    [0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11],
    [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
    [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9],
    [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1],
  ]

  for (let s = 0; s < subdivisions; s++) {
    const cache = new Map<string, number>()
    const next: Array<[number, number, number]> = []

    /* نقطة المنتصف بتنخزّن بالكاش عشان الأضلاع المشتركة ما تتكرر */
    const midpoint = (a: number, b: number): number => {
      const key = a < b ? `${a}_${b}` : `${b}_${a}`
      const hit = cache.get(key)
      if (hit !== undefined) return hit

      const [ax, ay, az] = points[a]
      const [bx, by, bz] = points[b]
      points.push([(ax + bx) / 2, (ay + by) / 2, (az + bz) / 2])

      const index = points.length - 1
      cache.set(key, index)
      return index
    }

    for (const [a, b, c] of faces) {
      const ab = midpoint(a, b)
      const bc = midpoint(b, c)
      const ca = midpoint(c, a)
      next.push([a, ab, ca], [b, bc, ab], [c, ca, bc], [ab, bc, ca])
    }

    faces = next
  }

  /* الإسقاط على سطح الكرة — بدونه المجسّم بيضل مضلّع مش كروي */
  points = points.map(([x, y, z]) => {
    const len = Math.hypot(x, y, z)
    return [x / len, y / len, z / len] as Vec3
  })

  const seen = new Set<string>()
  const edges: Array<[number, number]> = []

  for (const [a, b, c] of faces) {
    for (const [p, q] of [
      [a, b],
      [b, c],
      [c, a],
    ]) {
      const key = p < q ? `${p}_${q}` : `${q}_${p}`
      if (seen.has(key)) continue
      seen.add(key)
      edges.push([p, q])
    }
  }

  return { points, edges }
}

/*
| مستويان محسوبان مسبقاً. الاختيار حسب المقاس:
| التقسيم 2 (162 عقدة) بيحتاج ~180 بكسل عشان العقد تنفصل عن بعض؛
| تحت هيك بتندمج وبتقرأ ككتلة مصمتة بدل شبكة.
*/
const LODS = {
  1: buildIcosphere(1), /* 42 عقدة · 120 ضلع */
  2: buildIcosphere(2), /* 162 عقدة · 480 ضلع */
} as const

/* ميلان ثابت — بيكشف القطبين شوي فما تبين الكرة مسطّحة */
const TILT = -0.32

/*
| خلط لون مع أبيض. بيقبل rgb()/rgba() اللي بيرجّعها getComputedStyle
| وكمان #rrggbb. لو ما انعرف الشكل بنرجّع اللون كما هو بدل ما نرمي خطأ
| ونكسر الشعار كله.
*/
function mixWithWhite(input: string, amount: number): string {
  const rgb = input.match(/\d+/g)?.slice(0, 3).map(Number)

  const hex =
    !rgb && /^#[0-9a-f]{6}$/i.test(input)
      ? [1, 3, 5].map((i) => parseInt(input.slice(i, i + 2), 16))
      : null

  const channels = rgb ?? hex
  if (!channels || channels.length < 3) return input

  const [r, g, b] = channels.map((c) => Math.round(c + (255 - c) * amount))
  return `rgb(${r}, ${g}, ${b})`
}

/* ------------------------------------------------------------------ */

export function LogoSphere({
  className = '',
  /** حجم الرسم بالبكسل المنطقي. */
  size = 220,
  /** ثواني للدورة الكاملة. */
  spinSeconds = 22,
  /** اللون الأساسي — افتراضياً بيرث لون النص المحيط. */
  color = 'currentColor',
  /** درجة أفتح للأجزاء المضاءة، بتعطي إحساس الحجم. */
  colorLight,
  detail,
}: {
  className?: string
  size?: number
  spinSeconds?: number
  color?: string
  colorLight?: string
  /** 1 = 42 عقدة (افتراضي تحت 180px) · 2 = 162 عقدة */
  detail?: 1 | 2
}) {
  const canvasRef = useRef<HTMLCanvasElement>(null)

  /*
  | الكانفاس بيقرأ اللون المحسوب مرة وحدة وقت الرسم، فما بيعرف إنه
  | الوضع تبدّل. قبل الوضع الداكن هاد ما كان بيبيّن — الشعار كان
  | بشاشة الدخول بس وهي ما بتتبدّل تحت المستخدم.
  |
  | صار في شريط جانبي دائم، فلازم يعيد الرسم مع كل تبديل. منراقب
  | data-theme على <html> بدل ما نربط المكوّن بمزوّد السياق — هيك
  | بيضل مستقلاً وبيشتغل في أي مكان.
  */
  const theme = useThemeAttribute()
  const lod = detail ?? (size >= 180 ? 2 : 1)

  useEffect(() => {
    const canvas = canvasRef.current
    if (!canvas) return

    const ctx = canvas.getContext('2d')
    if (!ctx) return

    /*
    | canvas ما بيفهم currentColor، فمنقرأ اللون المحسوب من العنصر نفسه.
    | هيك الشعار بياخد لون النص المحيط فيه تلقائياً — زي SVG بالضبط —
    | وبيتبدّل معه لو تغيّر لون الحاوية.
    */
    const computed = getComputedStyle(canvas).color
    const base = color === 'currentColor' ? computed : color

    /*
    | الدرجة المضاءة: لو ما انعطت، منشتقها بخلط اللون الأساسي مع أبيض
    | بنسبة 45% — كافية تعطي حجم بلا ما تبهت الشكل.
    */
    const light = colorLight ?? mixWithWhite(base, 0.45)

    /*
    | العقد أغمق من الأضلاع عن قصد: هي نقاط الالتقاء وبدها تبين
    | كنقاط صلبة، بينما الأضلاع خيوط رفيعة بتحمل العمق بالتدرّج.
    */
    const midLight = mixWithWhite(base, 0.18)

    /* شاشات Retina: نرسم بدقة الجهاز وإلا بتطلع الحواف مهترئة */
    const dpr = Math.min(window.devicePixelRatio || 1, 2)
    canvas.width = size * dpr
    canvas.height = size * dpr
    ctx.scale(dpr, dpr)

    const cx = size / 2
    const cy = size / 2
    const radius = size * 0.4
    const cameraZ = 3.2

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches

    const cosT = Math.cos(TILT)
    const sinT = Math.sin(TILT)

    let raf = 0
    let start = 0

    /* مخزن مُعاد استخدامه — تخصيص مصفوفة كل إطار بيشغّل جامع القمامة */
    const { points: SPHERE, edges: EDGES } = LODS[lod]

    const projected = new Array(SPHERE.length).fill(null).map(() => ({
      x: 0,
      y: 0,
      depth: 0,
      scale: 0,
    }))

    function frame(now: number) {
      if (!start) start = now

      /* عند تفضيل تقليل الحركة منثبّت الزاوية على وضع يبيّن العمق */
      const angle = reduced ? 0.6 : ((now - start) / (spinSeconds * 1000)) * Math.PI * 2

      const cosA = Math.cos(angle)
      const sinA = Math.sin(angle)

      for (let i = 0; i < SPHERE.length; i++) {
        const [x0, y0, z0] = SPHERE[i]

        /* دوران حول Y ثم ميلان حول X */
        const x1 = x0 * cosA + z0 * sinA
        const z1 = -x0 * sinA + z0 * cosA
        const y2 = y0 * cosT - z1 * sinT
        const z2 = y0 * sinT + z1 * cosT

        /* إسقاط منظوري: القريب بيكبر، البعيد بيصغر */
        const perspective = cameraZ / (cameraZ - z2)

        const p = projected[i]
        p.x = cx + x1 * radius * perspective
        p.y = cy + y2 * radius * perspective
        p.depth = z2 /* -1 خلف، +1 أمام */
        p.scale = perspective
      }

      ctx!.clearRect(0, 0, size, size)

      /*
      | الأضلاع أولاً ثم العقد، وكل مجموعة مرتّبة بالعمق — الخلف قبل
      | الأمام عشان القريب يغطي البعيد زي الواقع.
      */

      const edgeOrder = EDGES.map((e, i) => ({
        i,
        z: (projected[e[0]].depth + projected[e[1]].depth) / 2,
      })).sort((a, b) => a.z - b.z)

      for (const { i } of edgeOrder) {
        const [a, b] = EDGES[i]
        const pa = projected[a]
        const pb = projected[b]

        /* 0 في الخلف تماماً، 1 في الأمام تماماً */
        const t = ((pa.depth + pb.depth) / 2 + 1) / 2

        ctx!.globalAlpha = 0.1 + t * 0.55
        ctx!.strokeStyle = t > 0.6 ? light : base
        ctx!.lineWidth = 0.35 + t * 0.85

        ctx!.beginPath()
        ctx!.moveTo(pa.x, pa.y)
        ctx!.lineTo(pb.x, pb.y)
        ctx!.stroke()
      }

      const nodeOrder = projected
        .map((p, i) => ({ i, z: p.depth }))
        .sort((a, b) => a.z - b.z)

      for (const { i } of nodeOrder) {
        const p = projected[i]
        const t = (p.depth + 1) / 2
        const r = (0.26 + t * 0.4) * p.scale * (lod === 1 ? 1.1 : 1)

        /*
        | تدرّج شعاعي مزاح للأعلى اليسار — بيعطي إحساس كرة مضيئة من
        | جهة وحدة بدل قرص مسطّح.
        */
        const grad = ctx!.createRadialGradient(
          p.x - r * 0.35,
          p.y - r * 0.35,
          r * 0.1,
          p.x,
          p.y,
          r,
        )
        grad.addColorStop(0, midLight)
        grad.addColorStop(1, base)

        ctx!.globalAlpha = 0.55 + t * 0.45
        ctx!.fillStyle = grad

        /* هالة خفيفة للعقد الأمامية فقط — بتعطي بريق بلا ضبابية عامة */
        ctx!.shadowBlur = 0
        ctx!.shadowColor = light

        ctx!.beginPath()
        ctx!.arc(p.x, p.y, r, 0, Math.PI * 2)
        ctx!.fill()
      }

      ctx!.shadowBlur = 0
      ctx!.globalAlpha = 1

      if (!reduced) raf = requestAnimationFrame(frame)
    }

    raf = requestAnimationFrame(frame)
    return () => cancelAnimationFrame(raf)
  }, [size, spinSeconds, color, colorLight, lod, theme])

  return (
    <canvas
      ref={canvasRef}
      role="img"
      aria-label="Onset Way"
      className={className}
      style={{ width: size, height: size }}
    />
  )
}

/* ------------------------------------------------------------------ */

function useThemeAttribute(): string {
  const [theme, setTheme] = useState(
    () => document.documentElement.dataset.theme ?? 'light',
  )

  useEffect(() => {
    const root = document.documentElement

    const observer = new MutationObserver(() => {
      setTheme(root.dataset.theme ?? 'light')
    })

    observer.observe(root, { attributes: true, attributeFilter: ['data-theme'] })

    return () => observer.disconnect()
  }, [])

  return theme
}
