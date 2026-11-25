import { useTranslation } from 'react-i18next'
import { PASSWORD_RULES } from '@/features/auth/passwordRules'

/*
| قائمة قواعد كلمة المرور — بتتحدث وأنت بتكتب.
|
| aria-live="polite" عشان قارئ الشاشة يعلن تحقق القاعدة بدل ما
| المستخدم يكتشف الرفض بعد الإرسال.
|
| عمودان على الشاشات المتوسطة وعمود واحد على الهاتف: نص زي
| "Groß- und Kleinschreibung" بالألماني ما بيسع بنص العرض على 375px.
*/

export function PasswordChecklist({ value }: { value: string }) {
  const { t } = useTranslation()

  if (value.length === 0) return null

  return (
    <ul aria-live="polite" className="mt-2.5 grid gap-x-4 gap-y-1 sm:grid-cols-2">
      {PASSWORD_RULES.map((rule) => {
        const ok = rule.test(value)

        return (
          <li
            key={rule.key}
            className={`flex items-center gap-1.5 text-[11px] ${ok ? 'text-success' : 'text-greige'}`}
          >
            {/*
              علامة الصح مش مقلوبة في RTL — هي رمز حالة مش سهم اتجاه،
              فبتضل زي ما هي. الترتيب بس بينعكس مع اتجاه الصفحة.
            */}
            <span aria-hidden>{ok ? '✓' : '○'}</span>
            {t(rule.key)}
          </li>
        )
      })}
    </ul>
  )
}
