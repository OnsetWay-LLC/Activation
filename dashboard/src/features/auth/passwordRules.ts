/*
| مرآة لـ Password::min(8)->mixedCase()->numbers()->symbols()
|
| نفس القواعد مستخدمة في ثلاث نقاط بالباك إند:
|   CreateSuperAdminRequest · ResetPasswordRequest · ChangePasswordRequest
|
| تعريف واحد هون يعني لو تغيّرت القواعد بالباك إند، مكان واحد بده تعديل.
| وهي للتغذية الراجعة الفورية فقط — الباك إند بيضل المرجع.
*/

export const PASSWORD_RULES = [
  { label: 'At least 8 characters', test: (v: string) => v.length >= 8 },
  { label: 'Upper and lower case', test: (v: string) => /[a-z]/.test(v) && /[A-Z]/.test(v) },
  { label: 'A number', test: (v: string) => /\d/.test(v) },
  { label: 'A symbol', test: (v: string) => /[^A-Za-z0-9]/.test(v) },
] as const

export function passwordMeetsRules(value: string): boolean {
  return PASSWORD_RULES.every((rule) => rule.test(value))
}
