import type { ReactNode } from 'react'
import { LogoSphere } from './LogoSphere'
import { useTheme } from './ThemeProvider'
import { ThemeToggle } from './ThemeToggle'

/*
|--------------------------------------------------------------------------
| Auth Layout
|--------------------------------------------------------------------------
|
| بطاقة شفافة فوق صورة صالون بملء الشاشة.
|
| صورتان، وحدة لكل وضع:
|   public/images/auth-bg.jpg        الفاتح
|   public/images/auth-bg-dark.jpg   الداكن
|
| لو صورة الوضع الداكن مش موجودة، الطبقة بترجع للتدرّج البديل
| تحتها — الشاشة بتضل شغّالة بلا صورة، ما بتنكسر.
|
| ثلاث طبقات فوق الصورة، كل وحدة بتحل مشكلة:
|   1. زحف Ken Burns بطيء  → الصورة تحس حيّة مش لقطة ميتة
|   2. تعتيم حوافّ (vignette) → بيشد العين للنص ويمنع الحواف من الانقطاع
|   3. توهّج دافئ خلف البطاقة → بيفصلها عن الصورة بلا إطار صلب
|
| كلها زخرفية فـ aria-hidden، والحركة بتتوقف مع prefers-reduced-motion.
|
*/

export function AuthLayout({
  title,
  subtitle,
  children,
  footer,
  badge,
}: {
  title: string
  subtitle: string
  children: ReactNode
  footer?: ReactNode
  /** اسم النظام اللي بتفتح بابه — شوف التعليق عند الاستخدام. */
  badge?: string
}) {
  const { theme } = useTheme()
  const dark = theme === 'dark'

  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden px-5 py-10">
      {/* ---------------------------------------------- background */}
      <div
        aria-hidden
        data-bg-drift
        className="absolute inset-0 bg-cover bg-center"
        style={{
          backgroundImage: dark
            ? "image-set(url('/images/auth-bg-dark.jpg') 1x), " +
              'linear-gradient(140deg, #2a231c 0%, #1b1712 55%, #100d0a 100%)'
            : "image-set(url('/images/auth-bg.jpg') 1x), " +
              'linear-gradient(140deg, #efe8dd 0%, #e3d8c9 55%, #cdbfae 100%)',
          animation: 'bg-drift 40s ease-in-out infinite',
        }}
      />

      {/* تعتيم الحواف — أعمق عند الأطراف، شفاف بالنص */}
      <div
        aria-hidden
        className={`absolute inset-0 ${
          dark
            ? 'bg-[radial-gradient(ellipse_at_center,transparent_30%,rgba(8,6,4,0.55)_100%)]'
            : 'bg-[radial-gradient(ellipse_at_center,transparent_35%,rgba(74,60,47,0.28)_100%)]'
        }`}
      />

      {/* توهّج دافئ يفصل البطاقة عن الصورة بلا إطار */}
      <div
        aria-hidden
        /* التوهّج بيخفت في الداكن — نفس شدّته بتعمل هالة بيضا غريبة */
        className={`absolute top-1/2 left-1/2 size-[640px] -translate-x-1/2 -translate-y-1/2 rounded-full blur-2xl ${
          dark
            ? 'bg-[radial-gradient(circle,rgba(201,168,132,0.16),transparent_68%)]'
            : 'bg-[radial-gradient(circle,rgba(255,250,242,0.5),transparent_68%)]'
        }`}
      />

      {/*
        زر الوضع فوق الصورة — المستخدم اللي بيفتح الصفحة بالليل لازم
        يقدر يبدّل قبل ما يسجّل دخوله مش بعده.
      */}
      <div className="absolute top-5 right-5 z-10 rounded-xl border border-line/60 bg-surface/70 backdrop-blur-md">
        <ThemeToggle />
      </div>

      {/* ---------------------------------------------- card */}
      <div className="relative w-full max-w-[560px]">
        <div
          data-card-in
          className="relative overflow-hidden rounded-[22px] border border-glass/55 bg-cream/85 px-8 py-11 backdrop-blur-md sm:px-14 sm:py-13"
          style={{
            /* ظل مركّب: قريب للحدّة، بعيد للعمق */
            boxShadow:
              '0 2px 6px -2px rgba(60,48,38,0.18), 0 32px 80px -28px rgba(60,48,38,0.55)',
            animation: 'card-in 0.85s cubic-bezier(0.22, 1, 0.36, 1) forwards',
          }}
        >
          {/* خط ضوء علوي — بيوهم إن الحافة بتلقط الإضاءة */}
          <div
            aria-hidden
            className="pointer-events-none absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-glass/80 to-transparent"
          />

          {/* ------------------------------------------ brand */}
          <div data-rise style={{ animationDelay: '0.12s' }} className="text-center">
            <LogoSphere className="mx-auto text-ink" size={92} spinSeconds={26} />

            {/*
              التباعد الواسع بيخلّي "ONSET WAY" أعرض من بطاقة الهاتف
              فبتلتفّ لسطرين. منصغّر الحجم والتباعد تحت sm عشان تضل
              سطر واحد — الشعار النصي بيخسر معناه لما ينكسر.
            */}
            <div className="mt-4 font-display text-[1.5rem] leading-none tracking-[0.28em] text-ink sm:text-[2.1rem] sm:tracking-[0.36em]">
              ONSET WAY
            </div>
            <div className="mt-2.5 text-[11px] font-medium tracking-[0.3em] text-ink-soft uppercase">
              Activation Center
            </div>

            {/* فاصل بحبّة في النص بدل خط أصم */}
            <div className="mt-7 flex items-center justify-center gap-2.5">
              <span className="h-px w-8 bg-gradient-to-r from-transparent to-cream-line" />
              <span className="size-1 rotate-45 bg-mocha/45" />
              <span className="h-px w-8 bg-gradient-to-l from-transparent to-cream-line" />
            </div>
          </div>


          {/*
            الشارة بتقول لأي نظام أنت داخل. اللوحة وواجهة العميل
            بيتشاركوا الهوية بالكامل، بس هما نظامان منفصلان: جدول
            مستخدمين مختلف، حارس JWT مختلف، ونقطة دخول مختلفة. صاحب
            الصالون ما بيقدر يدخل على اللوحة ولا العكس — فلازم يعرف
            من أول نظرة إنه على بابه هو.

            على شاشة الدخول بس: هناك العنوان "Welcome back" متطابق
            في الاثنين. شاشة التسجيل عنوانها بيوضّح السياق لحاله.
          */}
          {badge && (
            <div data-rise style={{ animationDelay: '0.16s' }} className="mt-5 flex justify-center">
              <span className="rounded-full border border-cream-line bg-cream-field px-3.5 py-1 text-[10.5px] font-medium tracking-[0.22em] text-greige uppercase">
                {badge}
              </span>
            </div>
          )}

          {/* ------------------------------------------ heading */}
          <h1
            data-rise
            style={{ animationDelay: '0.2s' }}
            className="mt-7 text-center font-display text-[2.45rem] leading-tight text-ink"
          >
            {title}
          </h1>

          <p
            data-rise
            style={{ animationDelay: '0.27s' }}
            className="mx-auto mt-4 max-w-[23rem] text-center text-[14px] leading-relaxed text-ink-soft"
          >
            {subtitle}
          </p>

          {/* ------------------------------------------ form */}
          <div data-rise style={{ animationDelay: '0.35s' }} className="mt-9">
            {children}
          </div>
        </div>

        {footer && (
          <div
            data-rise
            style={{ animationDelay: '0.45s' }}
            className="mt-6 text-center drop-shadow-[0_1px_2px_rgba(60,48,38,0.25)]"
          >
            {footer}
          </div>
        )}
      </div>
    </div>
  )
}
