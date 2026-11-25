import { useTheme } from './ThemeProvider'

/*
|--------------------------------------------------------------------------
| Scenic Background
|--------------------------------------------------------------------------
|
| صورة الصالون بملء الشاشة مع طبقاتها. مستخرجة من AuthLayout لأن
| شاشة الخطط صارت تحتاجها كمان: بطاقات الخطط زجاجية (backdrop-blur)،
| وبلا إشي وراها الضباب ما بيضبّب إشي والزجاج بيبان لون مسطّح.
|
| صورتان، وحدة لكل وضع:
|   public/images/auth-bg.jpg        الفاتح
|   public/images/auth-bg-dark.jpg   الداكن
|
| لو صورة الوضع الداكن مش موجودة، الطبقة بترجع للتدرّج البديل تحتها
| — الشاشة بتضل شغّالة بلا صورة، ما بتنكسر.
|
| ثلاث طبقات، كل وحدة بتحل مشكلة:
|   1. زحف Ken Burns بطيء  → الصورة تحس حيّة مش لقطة ميتة
|   2. تعتيم حوافّ          → بيشد العين للنص ويمنع الحواف من الانقطاع
|   3. توهّج دافئ بالنص     → بيفصل المحتوى عن الصورة بلا إطار صلب
|
| كلها زخرفية فـ aria-hidden، والحركة بتتوقف مع prefers-reduced-motion.
|
*/

export function ScenicBackground({ glow = true }: { glow?: boolean }) {
  const { theme } = useTheme()
  const dark = theme === 'dark'

  return (
    <>
      {/*
        غلاف للقلب الأفقي في العربي، والزحف على العنصر اللي جوّا.
        الاثنان بيستخدموا transform، ولو كانوا على نفس العنصر كانت
        الحركة بتغلب القلب وبيضل ضوء الصورة جاي من ورا النص.
      */}
      <div aria-hidden data-bg-flip className="absolute inset-0 overflow-hidden">
        <div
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
      </div>

      {/* تعتيم الحواف — أعمق عند الأطراف، شفاف بالنص */}
      <div
        aria-hidden
        className={`absolute inset-0 ${
          dark
            ? 'bg-[radial-gradient(ellipse_at_center,transparent_30%,rgba(8,6,4,0.55)_100%)]'
            : 'bg-[radial-gradient(ellipse_at_center,transparent_35%,rgba(74,60,47,0.28)_100%)]'
        }`}
      />

      {/*
        التوهّج بيخفت في الداكن — نفس شدّته بتعمل هالة بيضا غريبة.
        بينطفي في شاشة الخطط: هناك المحتوى بيملا العرض، فالتوهّج
        المركزي بيعمل بقعة فاتحة تحت بطاقة وحدة بس.
      */}
      {glow && (
        <div
          aria-hidden
          className={`absolute top-1/2 left-1/2 size-[640px] -translate-x-1/2 -translate-y-1/2 rounded-full blur-2xl ${
            dark
              ? 'bg-[radial-gradient(circle,rgba(201,168,132,0.16),transparent_68%)]'
              : 'bg-[radial-gradient(circle,rgba(255,250,242,0.5),transparent_68%)]'
          }`}
        />
      )}
    </>
  )
}
