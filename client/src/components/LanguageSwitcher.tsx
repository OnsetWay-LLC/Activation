import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CheckIcon, ChevronDownIcon, GlobeIcon } from './icons'
import { applyLanguage, LANGUAGES, type LanguageCode } from '@/i18n'

/*
|--------------------------------------------------------------------------
| Language Switcher
|--------------------------------------------------------------------------
|
| قائمة اللغات بأسمائها الأصلية. اللي بيدوّر على العربية بيدوّر على
| "العربية" مش على "Arabic" — فالقائمة بتضل مقروءة حتى لو الواجهة
| بلغة ما بيعرفها.
|
| كل خيار بياخد lang و dir خاصّين فيه: المتصفح بيختار الخط الصحيح
| لكل سطر (عربي · صيني · لاتيني) وبيرتّب النص باتجاهه، بلا ما نغيّر
| لغة الصفحة كلها لمجرّد فتح القائمة.
|
| المنطق المتكرّر في أي قائمة منسدلة — الإغلاق بالضغط برّا وبـEscape
| وإرجاع التركيز للزر — مكتوب هون مرّة وحدة.
|
*/

export function LanguageSwitcher({ className = '' }: { className?: string }) {
  const { t, i18n } = useTranslation()
  const [open, setOpen] = useState(false)

  const wrapRef = useRef<HTMLDivElement>(null)
  const buttonRef = useRef<HTMLButtonElement>(null)
  const listRef = useRef<HTMLDivElement>(null)

  const current = LANGUAGES.find((language) => language.code === i18n.language) ?? LANGUAGES[0]

  /*
  | pointerdown مش click: لو المستخدم ضغط على زر تاني، الإغلاق لازم
  | يصير قبل ما توصل الضغطة لهداك الزر عشان ما يتحرّك تحت إصبعه.
  */
  useEffect(() => {
    if (!open) return

    function onPointerDown(event: PointerEvent) {
      if (!wrapRef.current?.contains(event.target as Node)) setOpen(false)
    }

    function onKeyDown(event: KeyboardEvent) {
      if (event.key !== 'Escape') return
      setOpen(false)
      buttonRef.current?.focus()
    }

    document.addEventListener('pointerdown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)

    return () => {
      document.removeEventListener('pointerdown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
    }
  }, [open])

  /* عند الفتح بالكيبورد، التركيز بيروح للغة الحالية مش لأول وحدة */
  useEffect(() => {
    if (!open) return
    listRef.current?.querySelector<HTMLButtonElement>('[data-active="true"]')?.focus()
  }, [open])

  function choose(code: LanguageCode) {
    void i18n.changeLanguage(code)
    applyLanguage(code)
    setOpen(false)
    buttonRef.current?.focus()
  }

  /* الأسهم بتتنقّل داخل القائمة بدل ما تمرّر الصفحة خلف القائمة */
  function onListKeyDown(event: React.KeyboardEvent<HTMLDivElement>) {
    if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return
    event.preventDefault()

    const items = Array.from(
      listRef.current?.querySelectorAll<HTMLButtonElement>('button') ?? [],
    )
    const index = items.indexOf(document.activeElement as HTMLButtonElement)
    const step = event.key === 'ArrowDown' ? 1 : -1

    items[(index + step + items.length) % items.length]?.focus()
  }

  return (
    <div ref={wrapRef} className={`relative ${className}`}>
      <button
        ref={buttonRef}
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-haspopup="listbox"
        aria-expanded={open}
        aria-label={t('common.changeLanguage')}
        className="flex h-9 items-center gap-2 rounded-lg px-2.5 text-muted transition-colors hover:bg-sand/60 hover:text-charcoal"
      >
        <GlobeIcon className="size-[18px]" />

        {/*
          اسم اللغة بيختفي تحت sm — على 375px الشريط العلوي ما بيسع
          الاسم وزر الوضع مع بعض. الأيقونة بتضل كافية، والاسم موجود
          في aria-label لقارئ الشاشة.
        */}
        <span lang={current.code} dir={current.dir} className="hidden text-[13px] sm:inline">
          {current.label}
        </span>

        <ChevronDownIcon
          className={`size-3.5 transition-transform duration-200 ${open ? 'rotate-180' : ''}`}
        />
      </button>

      {open && (
        <div
          ref={listRef}
          role="listbox"
          aria-label={t('common.language')}
          onKeyDown={onListKeyDown}
          className="absolute top-full end-0 z-50 mt-2 w-44 overflow-hidden rounded-xl border border-line/70 bg-surface/95 py-1.5 shadow-[0_18px_40px_-16px_rgba(60,48,38,0.55)] backdrop-blur-md"
        >
          {LANGUAGES.map((language) => {
            const active = language.code === current.code

            return (
              <button
                key={language.code}
                type="button"
                role="option"
                aria-selected={active}
                data-active={active}
                lang={language.code}
                dir={language.dir}
                onClick={() => choose(language.code)}
                className={`flex w-full items-center justify-between gap-2 px-3.5 py-2 text-start text-[13.5px] transition-colors focus:outline-none focus-visible:bg-sand/70 ${
                  active ? 'bg-sand/45 text-charcoal' : 'text-muted hover:bg-sand/40 hover:text-charcoal'
                }`}
              >
                <span>{language.label}</span>
                {active && <CheckIcon className="size-3.5 text-mocha" />}
              </button>
            )
          })}
        </div>
      )}
    </div>
  )
}
