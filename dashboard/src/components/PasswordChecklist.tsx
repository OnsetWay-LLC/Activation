import { PASSWORD_RULES } from '@/features/auth/passwordRules'

/*
| قائمة قواعد كلمة المرور — بتتحدث وأنت بتكتب.
|
| aria-live="polite" عشان قارئ الشاشة يعلن تحقق القاعدة بدل ما
| المستخدم يكتشف الرفض بعد الإرسال.
*/

export function PasswordChecklist({ value }: { value: string }) {
  if (value.length === 0) return null

  return (
    <ul aria-live="polite" className="mt-2.5 grid grid-cols-2 gap-x-4 gap-y-1">
      {PASSWORD_RULES.map((rule) => {
        const ok = rule.test(value)
        return (
          <li
            key={rule.label}
            className={`flex items-center gap-1.5 text-[11px] ${
              ok ? 'text-success' : 'text-greige'
            }`}
          >
            <span aria-hidden>{ok ? '✓' : '○'}</span>
            {rule.label}
          </li>
        )
      })}
    </ul>
  )
}
