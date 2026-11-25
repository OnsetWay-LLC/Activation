/*
| مرآة لـ Password::min(8)->mixedCase()->numbers()->symbols()
| في CreateRegistrationRequest.
|
| هون منخزّن مفتاح ترجمة مش نص جاهز: نفس القاعدة بتنعرض بتسع لغات،
| فالنص بيتحدّد وقت العرض من i18n مش وقت التعريف.
|
| وهي للتغذية الراجعة الفورية فقط — الباك إند بيضل المرجع.
*/

export const PASSWORD_RULES = [
  { key: 'password.length', test: (v: string) => v.length >= 8 },
  { key: 'password.case', test: (v: string) => /[a-z]/.test(v) && /[A-Z]/.test(v) },
  { key: 'password.number', test: (v: string) => /\d/.test(v) },
  { key: 'password.symbol', test: (v: string) => /[^A-Za-z0-9]/.test(v) },
] as const

export function passwordMeetsRules(value: string): boolean {
  return PASSWORD_RULES.every((rule) => rule.test(value))
}
