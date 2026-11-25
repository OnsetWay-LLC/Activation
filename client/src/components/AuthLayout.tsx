import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { LanguageSwitcher } from './LanguageSwitcher'
import { LogoSphere } from './LogoSphere'
import { ScenicBackground } from './ScenicBackground'
import { ThemeToggle } from './ThemeToggle'

/*
|--------------------------------------------------------------------------
| Auth Layout
|--------------------------------------------------------------------------
|
| بطاقة شفافة فوق صورة صالون بملء الشاشة — الخلفية نفسها في
| ScenicBackground لأن شاشة الخطط بتستعملها كمان.
|
*/

export function AuthLayout({
  title,
  subtitle,
  children,
  footer,
  badge,
  longForm = false,
}: {
  title: string
  subtitle: string
  children: ReactNode
  footer?: ReactNode
  /** اسم النظام اللي بتفتح بابه — شوف التعليق عند الاستخدام. */
  badge?: string
  /**
   * البطاقة بتحمل نموذج طويل (التسجيل). تأثيران:
   *
   *   أعرض  → الحقول بتنرصّ صفوف بدل عمود واحد طويل
   *   أضغط  → الترويسة بتتقلّص (شعار أصغر، بلا فاصل، هوامش أضيق)
   *
   * الترويسة الكاملة بتاخد 200px قبل أول حقل. على شاشة الدخول هاد
   * مناسب — حقلان بس تحتها. على التسجيل بتدفع النموذج كله تحت حافة
   * الشاشة.
   *
   * الدخول بيضل بالشكل الأصلي: حقلان ممدودان على بطاقة عريضة
   * بيتركوا فراغ فاضي بنص الشاشة.
   */
  longForm?: boolean
}) {
  const { t } = useTranslation()

  return (
    <div className="relative flex min-h-screen items-start justify-center overflow-hidden px-4 py-10 sm:px-5">
      <ScenicBackground />

      {/*
        اللغة والوضع فوق الصورة — الاثنان لازم يكونوا متاحين قبل
        تسجيل الدخول: اللي بيفتح الصفحة بالليل بدّل الوضع، واللي ما
        بيقرا إنجليزي بدّل اللغة، وما بيقدر يعمل ولا وحدة من جوّا.

        end-5 مش right-5 عشان الشريط يروح للجهة الصحيحة في العربي.
      */}
      <div className="absolute top-3 end-3 z-20 flex items-center gap-1 rounded-xl border border-line/60 bg-surface/70 px-1 backdrop-blur-md sm:top-5 sm:end-5">
        <LanguageSwitcher />
        <span aria-hidden className="h-5 w-px bg-line/70" />
        <ThemeToggle />
      </div>

      {/* ---------------------------------------------- card */}
      {/*
        my-auto مع items-start بدل items-center: لما يكون في فراغ،
        الهوامش التلقائية بتمتصّه وبتوسّط البطاقة تماماً. ولما تكون
        البطاقة أطول من الشاشة (هاتف بالعرض · لوحة مفاتيح مفتوحة)
        بترجع صفر وبتلزق البطاقة بالأعلى.

        مع items-center لحاله، الفائض بينقسم على الطرفين والنص
        العلوي بيطلع فوق حدّ التمرير — في بعض المتصفحات بيصير غير
        قابل للوصول نهائياً.
      */}
      <div className={`relative my-auto w-full ${longForm ? 'max-w-[820px]' : 'max-w-[640px]'}`}>
        <div
          data-card-in
          className={
            'relative overflow-hidden rounded-[22px] border border-glass/55 bg-cream/85 px-5 backdrop-blur-md min-[400px]:px-6 ' +
            (longForm ? 'py-8 sm:px-12 sm:py-9' : 'py-11 sm:px-14 sm:py-13')
          }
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
            <LogoSphere className="mx-auto text-ink" size={longForm ? 58 : 92} spinSeconds={26} />

            {/*
              "ONSET WAY" اسم علامة مش نص قابل للترجمة — بيضل لاتيني
              بخطه وتباعده في كل اللغات. كلاس wordmark بيثبّت هاد حتى
              في الوضع العربي اللي بيلغي التباعد عن باقي الشاشة.
            */}
            <div
              className={`wordmark leading-none text-ink ${
                longForm
                  ? 'mt-3 text-[clamp(1rem,4.5vw,1.6rem)]'
                  : 'mt-4 text-[clamp(1rem,4.6vw,2.1rem)]'
              }`}
            >
              {t('brand.name')}
            </div>

            <div
              className={`text-[11px] font-medium tracking-[0.3em] text-ink-soft uppercase ${
                longForm ? 'mt-2' : 'mt-2.5'
              }`}
            >
              {t('brand.tagline')}
            </div>

            {/* فاصل بحبّة في النص بدل خط أصم — زخرفة، فبتنشال لما المساحة تلزم */}
            {!longForm && (
              <div className="mt-7 flex items-center justify-center gap-2.5">
                <span className="h-px w-8 bg-gradient-to-r from-transparent to-cream-line" />
                <span className="size-1 rotate-45 bg-mocha/45" />
                <span className="h-px w-8 bg-gradient-to-l from-transparent to-cream-line" />
              </div>
            )}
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
            className={`text-center font-display leading-tight text-ink ${
              longForm
                ? 'mt-6 text-[clamp(1.5rem,6.5vw,2rem)]'
                : 'mt-7 text-[clamp(1.6rem,7.5vw,2.45rem)]'
            }`}
          >
            {title}
          </h1>

          <p
            data-rise
            style={{ animationDelay: '0.27s' }}
            className={`mx-auto text-center text-[14px] leading-relaxed text-ink-soft ${
              longForm ? 'mt-3 max-w-[30rem]' : 'mt-4 max-w-[23rem]'
            }`}
          >
            {subtitle}
          </p>

          {/* ------------------------------------------ form */}
          <div data-rise style={{ animationDelay: '0.35s' }} className={longForm ? 'mt-6' : 'mt-9'}>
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
