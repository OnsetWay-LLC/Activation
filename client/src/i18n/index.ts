import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'

import ar from './locales/ar.json'
import de from './locales/de.json'
import en from './locales/en.json'
import es from './locales/es.json'
import fr from './locales/fr.json'
import it from './locales/it.json'
import pt from './locales/pt.json'
import tr from './locales/tr.json'
import zh from './locales/zh.json'

/*
|--------------------------------------------------------------------------
| Languages
|--------------------------------------------------------------------------
|
| الاسم الأصلي لكل لغة (endonym) مش الاسم بالإنجليزي: اللي بيدوّر على
| العربية بيدوّر على "العربية" مش على "Arabic". وهاد بيخلّي القائمة
| مقروءة بلا ما يعرف المستخدم لغة الواجهة الحالية.
|
| dir محفوظ هون مش محسوب: لغة RTL جديدة بتنضاف بسطر، بلا قائمة
| منفصلة تنسى تتحدّث.
|
*/

export type LanguageCode = 'en' | 'ar' | 'de' | 'es' | 'pt' | 'fr' | 'tr' | 'zh' | 'it'

export type Language = {
  code: LanguageCode
  /** الاسم كما تكتبه اللغة نفسها. */
  label: string
  dir: 'ltr' | 'rtl'
}

export const LANGUAGES: Language[] = [
  { code: 'en', label: 'English', dir: 'ltr' },
  { code: 'ar', label: 'العربية', dir: 'rtl' },
  { code: 'de', label: 'Deutsch', dir: 'ltr' },
  { code: 'es', label: 'Español', dir: 'ltr' },
  { code: 'pt', label: 'Português', dir: 'ltr' },
  { code: 'fr', label: 'Français', dir: 'ltr' },
  { code: 'tr', label: 'Türkçe', dir: 'ltr' },
  { code: 'zh', label: '中文', dir: 'ltr' },
  { code: 'it', label: 'Italiano', dir: 'ltr' },
]

const STORAGE_KEY = 'onsetway.client.lang'

export function isSupported(code: string): code is LanguageCode {
  return LANGUAGES.some((language) => language.code === code)
}

export function directionOf(code: string): 'ltr' | 'rtl' {
  return LANGUAGES.find((language) => language.code === code)?.dir ?? 'ltr'
}

/*
| الترتيب: اختيار محفوظ ← لغة المتصفح ← الإنجليزية.
|
| navigator.languages بيعطي قائمة مرتّبة بالتفضيل، ومنقصّ المنطقة
| ("de-AT" → "de") — ما منترجم لهجات، فالمنطقة ما بتفرق.
*/
function initialLanguage(): LanguageCode {
  try {
    const stored = localStorage.getItem(STORAGE_KEY)
    if (stored && isSupported(stored)) return stored
  } catch {
    /* التخزين محجوب (تصفح خاص) — منكمّل للمتصفح */
  }

  for (const tag of navigator.languages ?? [navigator.language]) {
    const base = tag.split('-')[0]?.toLowerCase()
    if (base && isSupported(base)) return base
  }

  return 'en'
}

/*
| lang و dir على <html> مش على حاوية داخلية: المتصفح بيبني عليهم
| اتجاه النص، وتقطيع الكلمات، والقوائم الأصلية (select و date)،
| وقارئات الشاشة بتغيّر نطقها معهم.
*/
export function applyLanguage(code: LanguageCode) {
  const root = document.documentElement

  root.lang = code
  root.dir = directionOf(code)

  try {
    localStorage.setItem(STORAGE_KEY, code)
  } catch {
    /* التخزين محجوب — الاختيار لهاي الجلسة فقط */
  }
}

void i18n.use(initReactI18next).init({
  resources: {
    en: { translation: en },
    ar: { translation: ar },
    de: { translation: de },
    es: { translation: es },
    pt: { translation: pt },
    fr: { translation: fr },
    tr: { translation: tr },
    zh: { translation: zh },
    it: { translation: it },
  },
  lng: initialLanguage(),
  fallbackLng: 'en',
  /*
  | Suspense مطفي: الموارد مضمّنة في الحزمة ومحمّلة قبل أول رسم،
  | فما في إشي ننتظره. وبلا هالسطر react-i18next بيعلّق الشجرة في
  | Suspense بلا fallback والشاشة بتطلع بيضا.
  */
  react: { useSuspense: false },
  interpolation: {
    /* React بيهرّب الخرج أصلاً — تهريب مزدوج بيطلع &amp; في النص */
    escapeValue: false,
  },
})

applyLanguage(i18n.language as LanguageCode)

export default i18n
