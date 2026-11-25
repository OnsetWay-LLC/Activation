import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react'

/*
|--------------------------------------------------------------------------
| Theme
|--------------------------------------------------------------------------
|
| الوضع محفوظ في data-theme على <html>، و Tailwind 4 بيولّد الألوان
| كـvar(--color-x) — فإعادة تعريف المتغيّرات تحت :root[data-theme='dark']
| بتقلب اللوحة كلها بلا أي صنف dark: في المكوّنات.
|
| ثلاث قيم مش اثنتين:
|
|   light   ثابت فاتح
|   dark    ثابت داكن
|   system  بيتبع إعداد الجهاز ويتغيّر معه حيّاً
|
| system هو الافتراضي، لأن المستخدم اللي ضابط جهازه على الداكن
| بيتوقّع نفس الشي هون بلا ما يضبط إشي.
|
*/

export type ThemeChoice = 'light' | 'dark' | 'system'
export type ResolvedTheme = 'light' | 'dark'

const STORAGE_KEY = 'onsetway.admin.theme'

type ThemeContextValue = {
  /** اللي اختاره المستخدم، بما فيه 'system'. */
  choice: ThemeChoice
  /** اللي بينعرض فعلياً بعد حلّ 'system'. */
  theme: ResolvedTheme
  setChoice: (choice: ThemeChoice) => void
  /** origin = نقطة الضغط بالبكسل؛ الكشف الدائري بيبدأ منها. */
  toggle: (origin?: { x: number; y: number }) => void
}

const ThemeContext = createContext<ThemeContextValue | null>(null)

function readStored(): ThemeChoice {
  try {
    const value = localStorage.getItem(STORAGE_KEY)
    if (value === 'light' || value === 'dark' || value === 'system') return value
  } catch {
    /* التخزين محجوب (تصفح خاص) — منرجع للافتراضي */
  }

  return 'system'
}

function systemTheme(): ResolvedTheme {
  return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export function ThemeProvider({ children }: { children: ReactNode }) {
  const [choice, setChoiceState] = useState<ThemeChoice>(readStored)
  const [systemValue, setSystemValue] = useState<ResolvedTheme>(systemTheme)

  /* تغيير إعداد الجهاز بينعكس فوراً لما يكون الاختيار 'system' */
  useEffect(() => {
    const media = window.matchMedia?.('(prefers-color-scheme: dark)')
    if (!media) return

    const onChange = (event: MediaQueryListEvent) => {
      setSystemValue(event.matches ? 'dark' : 'light')
    }

    media.addEventListener('change', onChange)
    return () => media.removeEventListener('change', onChange)
  }, [])

  const theme: ResolvedTheme = choice === 'system' ? systemValue : choice

  useEffect(() => {
    document.documentElement.dataset.theme = theme
  }, [theme])

  const commit = useCallback((next: ThemeChoice) => {
    setChoiceState(next)

    try {
      localStorage.setItem(STORAGE_KEY, next)
    } catch {
      /* التخزين محجوب — الاختيار بيضل لهاي الجلسة فقط */
    }
  }, [])

  const setChoice = useCallback(
    (next: ThemeChoice) => {
      /*
        الاحتياطي: تلاشي ناعم على الألوان. الصنف بينشال بعد 320ms —
        تركه دايماً بيخلّي كل انتقالات المرور في التطبيق بطيئة وغريبة.
      */
      const root = document.documentElement
      root.classList.add('theme-switching')
      window.setTimeout(() => root.classList.remove('theme-switching'), 320)

      commit(next)
    },
    [commit],
  )

  /*
  |--------------------------------------------------------------------------
  | Circular reveal
  |--------------------------------------------------------------------------
  |
  | الوضع الجديد بينكشف كدائرة بتكبر من زر التبديل نفسه، زي الفيديو.
  |
  | مبني على View Transitions API: المتصفح بياخد لقطة للحالة القديمة
  | وبيحطها تحت الجديدة، ومنحرّك clip-path على الطبقة الجديدة. النتيجة
  | إن التغيير بيبان طالع من مكان الضغطة مش حاصل فجأة في كل مكان.
  |
  | نصف القطر النهائي = المسافة لأبعد زاوية شاشة، وإلا بتضل زاوية
  | ما انكشفت لما يكون الزر قريب من طرف.
  |
  | الاحتياطي (Firefox وSafari، أو تقليل الحركة): التلاشي العادي فوق.
  | ما في فقدان وظيفة — الوضع بيتبدّل في الحالتين.
  |
  */
  const revealFrom = useCallback(
    (next: ThemeChoice, origin?: { x: number; y: number }) => {
      const root = document.documentElement

      const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches
      const startViewTransition = document.startViewTransition?.bind(document)

      if (!startViewTransition || reduceMotion || !origin) {
        setChoice(next)
        return
      }

      const transition = startViewTransition(() => {
        commit(next)
      })

      void transition.ready.then(() => {
        const { x, y } = origin

        const radius = Math.hypot(
          Math.max(x, window.innerWidth - x),
          Math.max(y, window.innerHeight - y),
        )

        root.animate(
          {
            clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${radius}px at ${x}px ${y}px)`],
          },
          {
            /* مقاسة من الفيديو: التبديل بياخد ~850ms من أول دائرة لآخر زاوية */
            duration: 850,
            easing: 'cubic-bezier(0.33, 0, 0.2, 1)',
            pseudoElement: '::view-transition-new(root)',
          },
        )
      })
    },
    [commit, setChoice],
  )

  /*
    الزر بيقلب بين فاتح وداكن حسب المعروض حالياً. لو كان على 'system'
    بيصير ثابتاً — وهاد المقصود: الضغط قرار صريح.
  */
  const toggle = useCallback(
    (origin?: { x: number; y: number }) => {
      revealFrom(theme === 'dark' ? 'light' : 'dark', origin)
    },
    [revealFrom, theme],
  )

  return (
    <ThemeContext.Provider value={{ choice, theme, setChoice, toggle }}>
      {children}
    </ThemeContext.Provider>
  )
}

export function useTheme(): ThemeContextValue {
  const context = useContext(ThemeContext)

  if (!context) {
    throw new Error('useTheme must be used inside ThemeProvider')
  }

  return context
}
