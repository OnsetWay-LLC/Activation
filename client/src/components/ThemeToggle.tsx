import { useTranslation } from 'react-i18next'
import { MoonIcon, SunIcon } from '@/components/icons'
import { useTheme } from '@/components/ThemeProvider'

/*
| زر تبديل الوضع. مشترك بين اللوحة وشاشات الدخول — المستخدم اللي
| بيفتح صفحة الدخول بالليل لازم يقدر يبدّل قبل ما يسجّل دخوله، مش
| بعده.
|
| الضغطة بتبعت إحداثياتها للمزوّد عشان الكشف الدائري يبدأ من الزر
| نفسه زي ما في الفيديو.
*/
export function ThemeToggle({ className = '' }: { className?: string }) {
  const { t } = useTranslation()
  const { theme, toggle } = useTheme()

  return (
    <button
      type="button"
      onClick={(event) => {
        /*
          مركز الزر مش نقطة الضغطة. سببان: في الفيديو الدائرة بتطلع
          من نص الزر بالضبط، والتفعيل بالكيبورد (Enter/Space) بيعطي
          clientX/Y = 0 — يعني الدائرة كانت رح تطلع من زاوية الشاشة.
        */
        const box = event.currentTarget.getBoundingClientRect()
        toggle({ x: box.left + box.width / 2, y: box.top + box.height / 2 })
      }}
      aria-label={theme === 'dark' ? t('common.theme.toLight') : t('common.theme.toDark')}
      className={`relative size-9 rounded-lg text-muted transition-colors hover:bg-sand/60 hover:text-charcoal ${className}`}
    >
      {/*
        الأيقونتان فوق بعض وبتتبادلا بدوران وتلاشي — التبديل الفوري
        بيبان كخلل، والدوران بيربط الحالتين ببعض.
      */}
      <SunIcon
        className={`absolute top-1/2 left-1/2 size-[18px] -translate-x-1/2 -translate-y-1/2 transition-all duration-300 ${
          theme === 'dark' ? 'rotate-0 scale-100 opacity-100' : '-rotate-90 scale-50 opacity-0'
        }`}
      />
      <MoonIcon
        className={`absolute top-1/2 left-1/2 size-[18px] -translate-x-1/2 -translate-y-1/2 transition-all duration-300 ${
          theme === 'dark' ? 'rotate-90 scale-50 opacity-0' : 'rotate-0 scale-100 opacity-100'
        }`}
      />
    </button>
  )
}
