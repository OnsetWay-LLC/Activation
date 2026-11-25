import {
  useCallback,
  useRef,
  useState,
  type CSSProperties,
  type HTMLAttributes,
  type ReactNode,
} from 'react'

/*
|--------------------------------------------------------------------------
| Tilt Card
|--------------------------------------------------------------------------
|
| بطاقة بتميل ثلاثي الأبعاد مع حركة المؤشّر، ومعها بقعة ضوء بتتبعه.
|
| كيف بتشتغل: منحسب موقع المؤشّر داخل البطاقة كنسبة (0..1)، ومنحوّلها
| لزاويتي rotateX و rotateY حوالين مركزها. الـ perspective على الغلاف
| مش على البطاقة نفسها — لو انحطّت على البطاقة كل وحدة بتصير إلها
| نقطة تلاشي خاصة والميلان بيبان مسطّح.
|
| ثلاث احتياطات:
|
|   1. التحديث داخل requestAnimationFrame. mousemove بيطلق أسرع من
|      الإطارات، وتحديث الحالة على كل حدث بيعمل عمل ضايع.
|
|   2. بينطفي مع prefers-reduced-motion — الميلان المستمر بيسبّب
|      دوخة لأصحاب اضطراب الدهليز.
|
|   3. بينطفي على أجهزة اللمس (pointer: coarse). ما في مؤشّر يتبعه،
|      واللمس كان بيخلّي البطاقة تعلق مايلة بعد رفع الإصبع.
|
*/

const MAX_TILT = 7 /* درجات — أكثر من هيك بيصير النص صعب القراءة */

type Tilt = { rx: number; ry: number; mx: number; my: number; active: boolean }

const REST: Tilt = { rx: 0, ry: 0, mx: 50, my: 50, active: false }

/*
| الخصائص الزايدة بتروح للغلاف الخارجي مش للداخلي. السبب: حركة
| الدخول ([data-card] مع --card-index) لازم تكون على نفس العنصر
| اللي عليه السمة، والداخلي محجوز للـtransform تبع الميلان.
*/
export function TiltCard({
  children,
  className = '',
  style,
  ...rest
}: HTMLAttributes<HTMLDivElement> & {
  children: ReactNode
  className?: string
  style?: CSSProperties
}) {
  const [tilt, setTilt] = useState<Tilt>(REST)
  const frame = useRef<number | null>(null)

  const enabled = useCallback(() => {
    if (typeof window === 'undefined') return false

    return (
      window.matchMedia('(hover: hover) and (pointer: fine)').matches &&
      !window.matchMedia('(prefers-reduced-motion: reduce)').matches
    )
  }, [])

  const onMove = useCallback(
    (event: React.MouseEvent<HTMLDivElement>) => {
      if (!enabled()) return

      const box = event.currentTarget.getBoundingClientRect()
      const x = (event.clientX - box.left) / box.width
      const y = (event.clientY - box.top) / box.height

      if (frame.current !== null) cancelAnimationFrame(frame.current)

      frame.current = requestAnimationFrame(() => {
        setTilt({
          /* y فوق = ميلان للخلف، فالإشارة معكوسة */
          rx: (0.5 - y) * MAX_TILT * 2,
          ry: (x - 0.5) * MAX_TILT * 2,
          mx: x * 100,
          my: y * 100,
          active: true,
        })
      })
    },
    [enabled],
  )

  const onLeave = useCallback(() => {
    if (frame.current !== null) cancelAnimationFrame(frame.current)
    setTilt(REST)
  }, [])

  return (
    /* الغلاف بيحمل المنظور، فكل البطاقات بتتشارك نفس نقطة التلاشي */
    <div {...rest} style={{ perspective: '1100px', ...style }} className={className}>
      <div
        onMouseMove={onMove}
        onMouseLeave={onLeave}
        style={{
          transform: `rotateX(${tilt.rx}deg) rotateY(${tilt.ry}deg) translateZ(0)`,
          transformStyle: 'preserve-3d',
          /* الرجوع للوضع المستوي أبطأ من الميلان — بيحس طبيعي أكثر */
          transition: tilt.active
            ? 'transform 120ms ease-out'
            : 'transform 500ms cubic-bezier(0.22, 1, 0.36, 1)',
        }}
        className="relative h-full"
      >
        {/*
          بقعة ضوء بتتبع المؤشّر. mix-blend-mode: soft-light بتخلّيها
          تضيء اللون اللي تحتها بدل ما تغسله بأبيض.
        */}
        <span
          aria-hidden
          className="pointer-events-none absolute inset-0 z-20 rounded-[var(--radius-card)] opacity-0 transition-opacity duration-300"
          style={{
            background: `radial-gradient(420px circle at ${tilt.mx}% ${tilt.my}%, rgba(255,246,232,0.30), transparent 62%)`,
            mixBlendMode: 'soft-light',
            opacity: tilt.active ? 1 : 0,
          }}
        />

        {children}
      </div>
    </div>
  )
}
