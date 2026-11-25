import { useTranslation } from 'react-i18next'
import { LanguageSwitcher } from './LanguageSwitcher'
import { LogoSphere } from './LogoSphere'
import { ThemeToggle } from './ThemeToggle'
import { LogoutIcon } from './icons'

/*
| شريط علوي خفيف لشاشات ما بعد الدخول.
|
| مش AppShell كامل بسايدبار زي لوحة الأدمن: العميل عنده شاشة وحدة
| لحد ما ينشط اشتراكه، وقائمة تنقّل بعنصر واحد بتحكي إنه في إشي
| ناقص. لما تنضاف شاشات، هون مكان القائمة.
|
| شفاف مع ضباب خلفي عشان صورة الخلفية تبان من وراه — نفس منطق
| بطاقات الخطط.
*/

export function AppBar({ onSignOut }: { onSignOut: () => void }) {
  const { t } = useTranslation()

  return (
    <header className="sticky top-0 z-30 border-b border-cream-line/50 bg-cream/70 backdrop-blur-xl">
      <div className="mx-auto flex h-16 max-w-[1200px] items-center justify-between gap-3 px-5">
        <div className="flex items-center gap-3">
          <LogoSphere className="text-ink" size={34} spinSeconds={34} />

          {/* الشعار النصي بيختفي على الهاتف — الكرة كافية كتعريف */}
          <span className="wordmark hidden text-[13px] leading-none text-ink sm:inline">
            {t('brand.name')}
          </span>
        </div>

        <div className="flex items-center gap-1">
          <LanguageSwitcher />
          <ThemeToggle />

          <span aria-hidden className="mx-1 h-5 w-px bg-cream-line" />

          <button
            type="button"
            onClick={onSignOut}
            /*
              aria-label دايماً موجودة مش بس على الهاتف: النص الظاهر
              بينخفى تحت sm، وبلا التسمية بيصير الزر بلا اسم لقارئ
              الشاشة. ولمّا النص ظاهر، التسمية بتطابقه فما في تكرار.
            */
            aria-label={t('home.signOut')}
            className="flex h-9 items-center gap-2 rounded-lg px-2.5 text-[13px] text-ink-soft transition-colors hover:bg-sand/60 hover:text-ink"
          >
            <LogoutIcon className="size-[18px]" />
            <span aria-hidden className="hidden sm:inline">{t('home.signOut')}</span>
          </button>
        </div>
      </div>
    </header>
  )
}
