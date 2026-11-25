/*
|--------------------------------------------------------------------------
| Thread Background
|--------------------------------------------------------------------------
|
| خيوط منحنية بتنساب ببطء خلف بطاقات المصادقة.
|
| SVG واحد بـ preserveAspectRatio="none" عشان يتمدد مع أي مقاس شاشة
| بلا حساب أبعاد بالجافاسكربت. ولا مؤقّت ولا مستمع resize — CSS بس.
|
| aria-hidden لأنه زخرفة صرفة: قارئ الشاشة ما إله شي يقوله عنه.
|
*/

type Thread = {
  d: string
  color: string
  width: number
  anim: 'thread-drift-a' | 'thread-drift-b'
  duration: number
  delay: number
}

const THREADS: Thread[] = [
  {
    d: 'M-50 180 C 180 90, 420 250, 660 150 S 1080 60, 1250 170',
    color: 'var(--color-taupe)',
    width: 1.1,
    anim: 'thread-drift-a',
    duration: 12,
    delay: 0,
  },
  {
    d: 'M-50 300 C 200 210, 380 380, 640 290 S 1020 200, 1250 300',
    color: 'var(--color-greige)',
    width: 0.9,
    anim: 'thread-drift-b',
    duration: 15,
    delay: -6,
  },
  {
    d: 'M-50 430 C 150 340, 450 520, 700 410 S 1060 330, 1250 440',
    color: 'var(--color-sand)',
    width: 1.6,
    anim: 'thread-drift-a',
    duration: 19,
    delay: -14,
  },
  {
    d: 'M-50 560 C 230 480, 430 640, 690 540 S 1040 470, 1250 570',
    color: 'var(--color-taupe)',
    width: 0.8,
    anim: 'thread-drift-b',
    duration: 13,
    delay: -20,
  },
  {
    d: 'M-50 90 C 260 20, 480 160, 720 70 S 1080 10, 1250 90',
    color: 'var(--color-sand)',
    width: 1.3,
    anim: 'thread-drift-b',
    duration: 17,
    delay: -9,
  },
  {
    d: 'M-50 660 C 190 590, 460 730, 710 640 S 1070 580, 1250 670',
    color: 'var(--color-greige)',
    width: 0.7,
    anim: 'thread-drift-a',
    duration: 21,
    delay: -3,
  },
]

export function ThreadBackground() {
  return (
    <div aria-hidden className="pointer-events-none fixed inset-0 overflow-hidden">
      <svg
        className="size-full"
        viewBox="0 0 1200 760"
        preserveAspectRatio="none"
        fill="none"
      >
        {THREADS.map((thread, i) => (
          <g
            key={i}
            data-thread
            style={{
              animation: `${thread.anim} ${thread.duration}s ease-in-out ${thread.delay}s infinite`,
              transformOrigin: 'center',
            }}
          >
            <path
              data-thread
              d={thread.d}
              stroke={thread.color}
              strokeWidth={thread.width}
              strokeLinecap="round"
              style={{
                animation: `thread-breathe ${thread.duration * 0.7}s ease-in-out ${
                  thread.delay
                }s infinite`,
              }}
            />
          </g>
        ))}
      </svg>
    </div>
  )
}
